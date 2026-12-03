<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Feature;

use Abdallah\AuditLog\Chain\ChainHasher;
use Abdallah\AuditLog\Chain\VerificationResult;
use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Support\ImmutableAuditEntry;
use Abdallah\AuditLog\Tests\Support\Widget;
use Abdallah\AuditLog\Tests\TestCase;
use Illuminate\Support\Facades\DB;

final class ChainTest extends TestCase
{
    private function seedHistory(): void
    {
        $widget = Widget::create(['name' => 'Anvil', 'price' => 10]);
        $widget->update(['price' => 12]);
        $widget->update(['name' => 'Hammer']);
        $widget->update(['notes' => 'forged']);
        $widget->delete();
    }

    public function test_every_entry_points_at_the_hash_of_the_one_before(): void
    {
        $this->seedHistory();

        $entries = AuditEntry::query()->orderBy('id')->get();
        $this->assertCount(5, $entries);
        $this->assertNull($entries[0]->prev_hash);
        foreach ($entries->skip(1) as $i => $entry) {
            $this->assertSame($entries[$i - 1]->hash, $entry->prev_hash);
        }
        $this->assertSame($entries->last()->hash, AuditLog::head());
        $this->assertCount(5, $entries->pluck('hash')->unique());
    }

    public function test_an_untouched_chain_verifies(): void
    {
        $this->seedHistory();

        $result = AuditLog::verify();

        $this->assertTrue($result->valid);
        $this->assertSame(5, $result->checked);
        $this->assertSame(AuditLog::head(), $result->head);
    }

    public function test_an_empty_log_verifies(): void
    {
        $result = AuditLog::verify();

        $this->assertTrue($result->valid);
        $this->assertSame(0, $result->checked);
    }

    public function test_changing_a_new_value_is_detected_at_that_entry(): void
    {
        $this->seedHistory();
        $target = AuditEntry::query()->where('event', 'updated')->orderBy('id')->first();

        DB::table('audit_logs')->where('id', $target->id)->update(['new_values' => json_encode(['price' => 1])]);

        $result = AuditLog::verify();
        $this->assertFalse($result->valid);
        $this->assertSame($target->id, $result->brokenEntryId);
        $this->assertSame(VerificationResult::CONTENT_ALTERED, $result->breakType);
    }

    public function test_changing_the_actor_is_detected(): void
    {
        $this->seedHistory();

        DB::table('audit_logs')->where('id', 3)->update(['actor_name' => 'Somebody Innocent']);

        $result = AuditLog::verify();
        $this->assertSame(3, $result->brokenEntryId);
        $this->assertSame(VerificationResult::CONTENT_ALTERED, $result->breakType);
    }

    public function test_changing_the_timestamp_or_event_is_detected(): void
    {
        $this->seedHistory();
        DB::table('audit_logs')->where('id', 2)->update(['event' => 'created']);
        $this->assertSame(2, AuditLog::verify()->brokenEntryId);

        DB::table('audit_logs')->where('id', 2)->update(['event' => 'updated', 'created_at' => '2020-01-01 00:00:00.000000']);
        $this->assertSame(2, AuditLog::verify()->brokenEntryId);
    }

    public function test_deleting_a_middle_entry_is_detected_at_the_entry_after_it(): void
    {
        $this->seedHistory();

        DB::table('audit_logs')->where('id', 3)->delete();

        $result = AuditLog::verify();
        $this->assertFalse($result->valid);
        $this->assertSame(4, $result->brokenEntryId);
        $this->assertSame(VerificationResult::LINK_BROKEN, $result->breakType);
        $this->assertStringContainsString('#4 does not follow entry #2', (string) $result->message);
    }

    public function test_deleting_the_first_entry_is_detected(): void
    {
        $this->seedHistory();

        DB::table('audit_logs')->where('id', 1)->delete();

        $result = AuditLog::verify();
        $this->assertSame(2, $result->brokenEntryId);
        $this->assertSame(VerificationResult::LINK_BROKEN, $result->breakType);
    }

    public function test_deleting_the_newest_entries_is_detected_through_the_head(): void
    {
        $this->seedHistory();

        DB::table('audit_logs')->where('id', '>=', 4)->delete();

        $result = AuditLog::verify();
        $this->assertFalse($result->valid);
        $this->assertSame(VerificationResult::HEAD_MISMATCH, $result->breakType);
        $this->assertSame(3, $result->brokenEntryId);
    }

    public function test_wiping_the_whole_table_is_detected(): void
    {
        $this->seedHistory();

        DB::table('audit_logs')->delete();

        $result = AuditLog::verify();
        $this->assertFalse($result->valid);
        $this->assertSame(VerificationResult::HEAD_MISMATCH, $result->breakType);
    }

    public function test_a_forged_row_cannot_be_inserted_without_the_signing_key(): void
    {
        $this->seedHistory();
        $last = AuditEntry::query()->orderByDesc('id')->first();

        $forged = [
            'event' => 'updated', 'auditable_type' => Widget::class, 'auditable_id' => '1',
            'old_values' => null, 'new_values' => json_encode(['name' => 'Evil']),
            'actor_kind' => 'user', 'actor_type' => null, 'actor_id' => '1', 'actor_name' => 'Admin',
            'ip_address' => null, 'user_agent' => null, 'meta' => null,
            'prev_hash' => $last->hash, 'created_at' => '2026-01-01 00:00:00.000000',
        ];
        // An attacker who knows the format but not the key can only use a plain hash.
        $forged['hash'] = hash('sha256', json_encode($forged));
        DB::table('audit_logs')->insert($forged);

        $result = AuditLog::verify();
        $this->assertFalse($result->valid);
        $this->assertSame($last->id + 1, $result->brokenEntryId);
        $this->assertSame(VerificationResult::CONTENT_ALTERED, $result->breakType);
    }

    public function test_the_first_break_is_reported_when_there_are_several(): void
    {
        $this->seedHistory();
        DB::table('audit_logs')->where('id', 4)->update(['actor_name' => 'x']);
        DB::table('audit_logs')->where('id', 2)->update(['actor_name' => 'y']);

        $this->assertSame(2, AuditLog::verify()->brokenEntryId);
    }

    public function test_a_log_rewritten_back_to_an_older_head_is_caught_by_the_expected_head(): void
    {
        Widget::create(['name' => 'One']);
        $anchor = AuditLog::head();
        Widget::create(['name' => 'Two']);

        $this->assertTrue(AuditLog::verify($anchor)->valid === false);
        $this->assertSame(VerificationResult::EXPECTED_HEAD_MISMATCH, AuditLog::verify($anchor)->breakType);
        $this->assertTrue(AuditLog::verify(AuditLog::head())->valid);
    }

    public function test_a_different_signing_key_fails_verification(): void
    {
        $this->seedHistory();

        config()->set('audit-log.hash_key', 'another-key');
        $this->app->forgetInstance(ChainHasher::class);
        $this->app->forgetInstance(\Abdallah\AuditLog\Chain\ChainVerifier::class);
        $this->app->forgetInstance(\Abdallah\AuditLog\AuditManager::class);

        $this->assertFalse(AuditLog::verify()->valid);
    }

    public function test_entries_are_append_only_through_the_model(): void
    {
        Widget::create(['name' => 'Anvil']);
        $entry = AuditEntry::query()->sole();

        $this->expectException(ImmutableAuditEntry::class);
        $entry->update(['actor_name' => 'Tampered']);
    }

    public function test_entries_cannot_be_deleted_through_the_model(): void
    {
        Widget::create(['name' => 'Anvil']);

        $this->expectException(ImmutableAuditEntry::class);
        AuditEntry::query()->sole()->delete();
    }

    public function test_the_verify_command_reports_a_clean_log(): void
    {
        $this->seedHistory();

        $this->artisan('audit:verify')
            ->expectsOutputToContain('entries checked  5')
            ->expectsOutputToContain('OK, every entry matches')
            ->assertExitCode(0);
    }

    public function test_the_verify_command_reports_the_first_break_and_fails(): void
    {
        $this->seedHistory();
        DB::table('audit_logs')->where('id', 3)->update(['actor_name' => 'Somebody Innocent']);

        $this->artisan('audit:verify')
            ->expectsOutputToContain('BROKEN at entry #3 (content_altered)')
            ->assertExitCode(1);
    }

    public function test_the_verify_command_can_print_json_and_check_an_expected_head(): void
    {
        Widget::create(['name' => 'One']);

        $this->artisan('audit:verify', ['--json' => true])
            ->expectsOutputToContain('"valid": true')
            ->assertExitCode(0);

        $this->artisan('audit:verify', ['--expect-head' => str_repeat('0', 64)])
            ->expectsOutputToContain('expected_head_mismatch')
            ->assertExitCode(1);
    }
}
