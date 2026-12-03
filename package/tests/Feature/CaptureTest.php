<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Feature;

use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Tests\Support\CreatedOnlyWidget;
use Abdallah\AuditLog\Tests\Support\RestrictedWidget;
use Abdallah\AuditLog\Tests\Support\SoftWidget;
use Abdallah\AuditLog\Tests\Support\Thing;
use Abdallah\AuditLog\Tests\Support\Widget;
use Abdallah\AuditLog\Tests\TestCase;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

final class CaptureTest extends TestCase
{
    public function test_creating_a_model_records_its_new_values_and_no_old_ones(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'price' => 10]);

        $entry = AuditEntry::query()->sole();
        $this->assertSame('created', $entry->event);
        $this->assertSame(Widget::class, $entry->auditable_type);
        $this->assertSame((string) $widget->id, $entry->auditable_id);
        $this->assertNull($entry->old_values);
        $this->assertSame('Anvil', $entry->new_values['name']);
        $this->assertEquals(10, $entry->new_values['price']);
    }

    public function test_updating_records_only_the_changed_fields_with_old_and_new_values(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'price' => 10, 'notes' => 'heavy']);
        $widget->update(['price' => 12, 'notes' => 'heavy']);

        $entry = AuditEntry::query()->where('event', 'updated')->sole();
        $this->assertSame(['price'], array_keys($entry->new_values));
        $this->assertEquals(10, $entry->old_values['price']);
        $this->assertEquals(12, $entry->new_values['price']);
    }

    public function test_an_update_that_changes_nothing_records_nothing(): void
    {
        $widget = Widget::create(['name' => 'Anvil']);
        $widget->update(['name' => 'Anvil']);
        $widget->touch();

        $this->assertSame(1, AuditEntry::query()->count());
    }

    public function test_deleting_records_the_last_known_values(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'price' => 10]);
        $widget->delete();

        $entry = AuditEntry::query()->where('event', 'deleted')->sole();
        $this->assertSame('Anvil', $entry->old_values['name']);
        $this->assertNull($entry->new_values);
    }

    public function test_updated_at_and_created_at_are_not_recorded_by_default(): void
    {
        Widget::create(['name' => 'Anvil']);

        $entry = AuditEntry::query()->sole();
        $this->assertArrayNotHasKey('created_at', $entry->new_values);
        $this->assertArrayNotHasKey('updated_at', $entry->new_values);
    }

    public function test_include_exclude_and_redact_lists_of_the_model_are_applied(): void
    {
        $widget = RestrictedWidget::create(['name' => 'Anvil', 'price' => 10, 'notes' => 'x', 'password' => 'hunter2']);
        $widget->update(['name' => 'Hammer', 'price' => 11, 'notes' => 'y']);

        $created = AuditEntry::query()->where('event', 'created')->sole();
        // notes is not included, price is excluded, name is redacted.
        $this->assertSame(['name', 'password'], array_keys($created->new_values));
        $this->assertSame('[redacted]', $created->new_values['name']);

        $updated = AuditEntry::query()->where('event', 'updated')->sole();
        $this->assertSame(['name'], array_keys($updated->new_values));
        $this->assertSame('[redacted]', $updated->old_values['name']);
        $this->assertSame('[redacted]', $updated->new_values['name']);
    }

    public function test_global_redact_list_hides_passwords_but_still_records_that_they_changed(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'password' => 'first-secret']);
        $widget->update(['password' => 'second-secret']);

        $entry = AuditEntry::query()->where('event', 'updated')->sole();
        $this->assertSame('[redacted]', $entry->old_values['password']);
        $this->assertSame('[redacted]', $entry->new_values['password']);
        $this->assertStringNotContainsString('secret', (string) json_encode(AuditEntry::query()->get()->toArray()));
    }

    public function test_config_exclude_applies_to_every_model(): void
    {
        config()->set('audit-log.exclude', ['updated_at', 'created_at', 'notes']);

        Widget::create(['name' => 'Anvil', 'notes' => 'private']);

        $this->assertArrayNotHasKey('notes', AuditEntry::query()->sole()->new_values);
    }

    public function test_a_model_can_narrow_the_recorded_events(): void
    {
        $widget = CreatedOnlyWidget::create(['name' => 'Anvil']);
        $widget->update(['name' => 'Hammer']);
        $widget->delete();

        $this->assertSame(['created'], AuditEntry::query()->pluck('event')->all());
    }

    public function test_config_can_narrow_the_recorded_events(): void
    {
        config()->set('audit-log.events', ['deleted']);

        $widget = Widget::create(['name' => 'Anvil']);
        $widget->delete();

        $this->assertSame(['deleted'], AuditEntry::query()->pluck('event')->all());
    }

    public function test_audit_meta_is_stored_with_the_entry(): void
    {
        RestrictedWidget::create(['name' => 'Anvil']);

        $this->assertSame(['source' => 'tests', 'event' => 'created'], AuditEntry::query()->sole()->meta);
    }

    public function test_soft_delete_restore_and_force_delete_have_their_own_events(): void
    {
        $widget = SoftWidget::create(['name' => 'Anvil']);
        $widget->delete();
        $widget->restore();
        $widget->forceDelete();

        $this->assertSame(
            ['created', 'deleted', 'restored', 'force_deleted'],
            AuditEntry::query()->orderBy('id')->pluck('event')->all(),
        );

        $softDeleted = AuditEntry::query()->where('event', 'deleted')->sole();
        $this->assertArrayHasKey('deleted_at', $softDeleted->new_values);
        $this->assertArrayNotHasKey('deleted_at', $softDeleted->old_values);

        $restored = AuditEntry::query()->where('event', 'restored')->sole();
        $this->assertNull($restored->new_values['deleted_at'] ?? null);
        $this->assertNotNull($restored->old_values['deleted_at']);
    }

    public function test_uuid_keys_are_stored_as_strings(): void
    {
        $thing = Thing::create(['name' => 'Sprocket']);

        $entry = AuditEntry::query()->sole();
        $this->assertSame($thing->id, $entry->auditable_id);
        $this->assertCount(1, $thing->auditHistory());
    }

    public function test_the_morph_map_is_respected(): void
    {
        Relation::morphMap(['widget' => Widget::class]);

        try {
            $widget = Widget::create(['name' => 'Anvil']);
            $widget->update(['name' => 'Hammer']);

            $this->assertSame('widget', AuditEntry::query()->first()->auditable_type);
            $this->assertCount(2, $widget->auditHistory());
            $this->assertInstanceOf(Widget::class, AuditEntry::query()->first()->auditable);
        } finally {
            Relation::morphMap([], false);
        }
    }

    public function test_without_auditing_records_nothing_and_restores_the_state(): void
    {
        AuditLog::withoutAuditing(fn () => Widget::create(['name' => 'Silent']));
        $this->assertSame(0, AuditEntry::query()->count());

        Widget::create(['name' => 'Loud']);
        $this->assertSame(1, AuditEntry::query()->count());
    }

    public function test_the_master_switch_turns_recording_off(): void
    {
        config()->set('audit-log.enabled', false);

        Widget::create(['name' => 'Anvil']);

        $this->assertSame(0, AuditEntry::query()->count());
    }

    public function test_the_audit_entry_rolls_back_with_the_surrounding_transaction(): void
    {
        try {
            DB::transaction(function (): void {
                Widget::create(['name' => 'Ghost']);
                throw new \RuntimeException('fail');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame(0, AuditEntry::query()->count());
        $this->assertTrue(AuditLog::verify()->valid);
    }
}
