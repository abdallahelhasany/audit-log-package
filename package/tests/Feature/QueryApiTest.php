<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Feature;

use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Tests\Support\TestUser;
use Abdallah\AuditLog\Tests\Support\Widget;
use Abdallah\AuditLog\Tests\TestCase;
use Carbon\CarbonImmutable;

final class QueryApiTest extends TestCase
{
    public function test_the_history_of_a_record_is_ordered_oldest_first_and_only_covers_that_record(): void
    {
        $a = Widget::create(['name' => 'A']);
        $b = Widget::create(['name' => 'B']);
        $a->update(['name' => 'A2']);
        $b->update(['name' => 'B2']);

        $history = $a->auditHistory();

        $this->assertSame(['created', 'updated'], $history->pluck('event')->all());
        $this->assertSame('A2', $history->last()->new_values['name']);
        $this->assertSame($history->pluck('id')->all(), $a->audits->pluck('id')->all());
    }

    public function test_the_history_can_be_read_newest_first_through_the_model_and_the_facade(): void
    {
        $a = Widget::create(['name' => 'A']);
        $a->update(['name' => 'A2']);

        $this->assertSame(['updated', 'created'], $a->auditHistory(true)->pluck('event')->all());
        $this->assertSame(['updated', 'created'], AuditLog::historyFor($a, true)->pluck('event')->all());
        $this->assertSame(['created', 'updated'], AuditLog::historyFor($a)->pluck('event')->all());
    }

    public function test_changes_pairs_old_and_new_values_per_field(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'notes' => 'a']);
        $widget->update(['name' => 'Hammer', 'notes' => null]);

        $changes = $widget->auditHistory()->last()->changes()->keyBy('field');

        $this->assertSame('Anvil', $changes['name']->old);
        $this->assertSame('Hammer', $changes['name']->new);
        $this->assertSame('a', $changes['notes']->old);
        $this->assertNull($changes['notes']->new);
        $this->assertTrue($changes['notes']->hadOld && $changes['notes']->hasNew);

        $created = $widget->auditHistory()->first()->changes()->keyBy('field');
        $this->assertFalse($created['name']->hadOld);
        $this->assertTrue($created['name']->hasNew);
    }

    public function test_entries_can_be_filtered_by_actor_event_and_time(): void
    {
        $mariam = TestUser::create(['name' => 'Mariam']);
        $omar = TestUser::create(['name' => 'Omar']);

        $this->actingAs($mariam);
        $widget = Widget::create(['name' => 'Anvil']);
        $this->actingAs($omar);
        $widget->update(['name' => 'Hammer']);

        $this->assertSame(1, AuditLog::query()->byActor('user', $omar->id)->count());
        $this->assertSame(2, AuditLog::query()->byActor('user')->count());
        $this->assertSame(['created'], AuditLog::query()->ofEvent('created')->pluck('event')->all());

        $this->assertSame(2, AuditLog::query()->between(CarbonImmutable::now()->subMinute())->count());
        $this->assertSame(0, AuditLog::query()->between(CarbonImmutable::now()->subDay(), CarbonImmutable::now()->subHour())->count());
    }

    public function test_an_entry_knows_when_it_happened_and_resolves_its_record(): void
    {
        $widget = Widget::create(['name' => 'Anvil']);

        $entry = AuditEntry::query()->sole();

        $this->assertTrue($entry->occurredAt()->diffInSeconds(now(), true) < 5);
        $this->assertTrue($entry->auditable->is($widget));
    }

    public function test_the_history_survives_the_deletion_of_the_record(): void
    {
        $widget = Widget::create(['name' => 'Anvil']);
        $widget->delete();

        $history = AuditLog::historyFor($widget);

        $this->assertSame(['created', 'deleted'], $history->pluck('event')->all());
        $this->assertNull($history->last()->auditable);
    }
}
