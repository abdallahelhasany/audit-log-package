<?php

declare(strict_types=1);

namespace Abdallah\AuditLog\Tests\Feature;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use Abdallah\AuditLog\Tests\Support\FixedActorResolver;
use Abdallah\AuditLog\Tests\Support\MakeWidgetCommand;
use Abdallah\AuditLog\Tests\Support\TestUser;
use Abdallah\AuditLog\Tests\Support\TouchWidgetJob;
use Abdallah\AuditLog\Tests\Support\Widget;
use Abdallah\AuditLog\Tests\TestCase;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Route;

final class ActorTest extends TestCase
{
    public function test_an_http_request_records_user_snapshot_ip_and_user_agent(): void
    {
        $user = TestUser::create(['name' => 'Mariam Hassan', 'email' => 'mariam@example.test']);
        Route::post('/widgets', fn () => Widget::create(['name' => 'Anvil']));

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->withHeaders(['User-Agent' => 'TestBrowser/1.0'])
            ->postJson('/widgets')
            ->assertSuccessful();

        $entry = AuditEntry::query()->sole();
        $this->assertSame('user', $entry->actor_kind);
        $this->assertSame((string) $user->id, $entry->actor_id);
        $this->assertSame(TestUser::class, $entry->actor_type);
        $this->assertSame('Mariam Hassan', $entry->actor_name);
        $this->assertSame('203.0.113.7', $entry->ip_address);
        $this->assertSame('TestBrowser/1.0', $entry->user_agent);
    }

    public function test_the_name_is_a_snapshot_and_survives_a_rename_of_the_user(): void
    {
        $user = TestUser::create(['name' => 'Mariam Hassan']);
        $this->actingAs($user);
        Widget::create(['name' => 'Anvil']);

        $user->update(['name' => 'Mariam Ali']);

        $this->assertSame('Mariam Hassan', AuditEntry::query()->sole()->actor_name);
    }

    public function test_an_unauthenticated_request_is_recorded_as_a_guest_with_its_ip(): void
    {
        Route::post('/widgets', fn () => Widget::create(['name' => 'Anvil']));

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->postJson('/widgets')->assertSuccessful();

        $entry = AuditEntry::query()->sole();
        $this->assertSame('guest', $entry->actor_kind);
        $this->assertSame('198.51.100.9', $entry->ip_address);
    }

    public function test_a_console_command_is_attributed_to_the_command(): void
    {
        $this->app->make(Kernel::class)->registerCommand(new MakeWidgetCommand());

        $this->artisan('widgets:make')->assertSuccessful();

        $entry = AuditEntry::query()->sole();
        $this->assertSame('console', $entry->actor_kind);
        $this->assertStringStartsWith('artisan', (string) $entry->actor_name);
        $this->assertNull($entry->ip_address);
    }

    public function test_a_named_system_actor_can_be_set_for_a_block_of_work(): void
    {
        AuditLog::as('nightly-import', fn () => Widget::create(['name' => 'Imported']));

        $entry = AuditEntry::query()->sole();
        $this->assertSame('system', $entry->actor_kind);
        $this->assertSame('nightly-import', $entry->actor_name);
    }

    public function test_an_explicit_actor_object_overrides_the_authenticated_user(): void
    {
        $this->actingAs(TestUser::create(['name' => 'Someone Else']));
        $actor = new Actor(Actor::USER, 'Omar Khaled', 'App\\Models\\User', '9', '192.0.2.44', 'Seeder/1.0');

        AuditLog::as($actor, fn () => Widget::create(['name' => 'Anvil']));

        $entry = AuditEntry::query()->sole();
        $this->assertSame('Omar Khaled', $entry->actor_name);
        $this->assertSame('9', $entry->actor_id);
        $this->assertSame('192.0.2.44', $entry->ip_address);
    }

    public function test_a_queued_job_is_attributed_to_the_job_and_the_actor_is_released_afterwards(): void
    {
        TouchWidgetJob::dispatch('Job made');
        Widget::create(['name' => 'After job']);

        $entries = AuditEntry::query()->orderBy('id')->get();
        $this->assertSame('job', $entries[0]->actor_kind);
        $this->assertStringContainsString('TouchWidgetJob', (string) $entries[0]->actor_name);
        $this->assertSame('console', $entries[1]->actor_kind);
    }

    public function test_nested_actor_blocks_restore_the_outer_actor(): void
    {
        AuditLog::as('outer', function (): void {
            AuditLog::as('inner', fn () => Widget::create(['name' => 'one']));
            Widget::create(['name' => 'two']);
        });

        $this->assertSame(['inner', 'outer'], AuditEntry::query()->orderBy('id')->pluck('actor_name')->all());
    }

    public function test_the_actor_is_released_when_the_callback_throws(): void
    {
        try {
            AuditLog::as('failing', fn () => throw new \RuntimeException('boom'));
        } catch (\RuntimeException) {
        }

        Widget::create(['name' => 'After']);

        $this->assertSame('console', AuditEntry::query()->sole()->actor_kind);
    }

    public function test_a_custom_actor_resolver_can_be_configured(): void
    {
        config()->set('audit-log.actor_resolver', FixedActorResolver::class);
        $this->app->forgetInstance(\Abdallah\AuditLog\Contracts\ActorResolver::class);
        $this->app->forgetInstance(\Abdallah\AuditLog\Recorder::class);

        Widget::create(['name' => 'Anvil']);

        $this->assertSame('fixed-resolver', AuditEntry::query()->sole()->actor_name);
    }

    public function test_actor_labels_read_naturally(): void
    {
        $this->assertSame('Mariam (user #2)', (new Actor(Actor::USER, 'Mariam', null, '2'))->label());
        $this->assertSame('System: sync', Actor::system('sync')->label());
        $this->assertSame('Console: artisan db:seed', Actor::console('artisan db:seed')->label());
    }
}
