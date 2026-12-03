<?php

namespace Tests\Feature;

use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $mariam;

    private User $omar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mariam = User::create(['name' => 'Mariam Hassan', 'email' => 'm@example.test', 'password' => 'x']);
        $this->omar = User::create(['name' => 'Omar Khaled', 'email' => 'o@example.test', 'password' => 'x']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Desk Lamp', 'sku' => 'LMP-1', 'price' => '49.00', 'stock' => 10, 'status' => 'draft', 'notes' => '',
        ], $overrides);
    }

    public function test_creating_a_product_through_the_screen_records_the_acting_user_and_request(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->withHeaders(['User-Agent' => 'DemoBrowser/2.0'])
            ->post('/products', $this->payload())
            ->assertRedirect('/products');

        $entry = AuditEntry::query()->sole();
        $this->assertSame('created', $entry->event);
        $this->assertSame('Mariam Hassan', $entry->actor_name);
        $this->assertSame((string) $this->mariam->id, $entry->actor_id);
        $this->assertSame('203.0.113.5', $entry->ip_address);
        $this->assertSame('DemoBrowser/2.0', $entry->user_agent);
    }

    public function test_the_header_switch_changes_who_is_recorded(): void
    {
        $this->post('/acting-as', ['user_id' => $this->omar->id])->assertRedirect();
        $this->post('/products', $this->payload());

        $this->assertSame('Omar Khaled', AuditEntry::query()->sole()->actor_name);
    }

    public function test_switching_to_an_unknown_user_is_rejected(): void
    {
        $this->post('/acting-as', ['user_id' => 9999])->assertSessionHasErrors('user_id');
    }

    public function test_updating_records_old_and_new_values_and_the_history_page_shows_them(): void
    {
        $this->post('/products', $this->payload());
        $product = Product::sole();

        $this->post('/acting-as', ['user_id' => $this->omar->id]);
        $this->put("/products/{$product->id}", $this->payload(['price' => '54.00', 'status' => 'active']))
            ->assertRedirect('/products');

        $entry = AuditEntry::query()->where('event', 'updated')->sole();
        $this->assertEquals(49, $entry->old_values['price']);
        $this->assertEquals(54, $entry->new_values['price']);
        $this->assertSame('draft', $entry->old_values['status']);

        $this->get("/products/{$product->id}/history")
            ->assertOk()
            ->assertSee('Omar Khaled')
            ->assertSee('user #'.$this->omar->id)
            ->assertSeeInOrder(['Before', 'After'])
            ->assertSee('draft')
            ->assertSee('active')
            ->assertSee('Mariam Hassan');
    }

    public function test_an_unchanged_save_writes_no_entry(): void
    {
        $this->post('/products', $this->payload());
        $product = Product::sole();

        $this->put("/products/{$product->id}", $this->payload());

        $this->assertSame(1, AuditEntry::query()->count());
    }

    public function test_deleting_keeps_the_history_available(): void
    {
        $this->post('/products', $this->payload());
        $product = Product::sole();

        $this->delete("/products/{$product->id}")->assertRedirect('/products');

        $this->assertSame(0, Product::count());
        $this->get("/products/{$product->id}/history")
            ->assertOk()
            ->assertSee('Desk Lamp')
            ->assertSee('Deleted');
    }

    public function test_the_history_of_an_unknown_product_is_a_404(): void
    {
        $this->get('/products/12345/history')->assertNotFound();
    }

    public function test_validation_blocks_bad_input_and_records_nothing(): void
    {
        $this->post('/products', $this->payload(['price' => 'abc', 'status' => 'weird', 'name' => '']))
            ->assertSessionHasErrors(['price', 'status', 'name']);

        $this->assertSame(0, AuditEntry::query()->count());
    }

    public function test_the_sku_must_be_unique_but_may_be_kept_on_update(): void
    {
        $this->post('/products', $this->payload());
        $this->post('/products', $this->payload(['name' => 'Other']))->assertSessionHasErrors('sku');

        $product = Product::sole();
        $this->put("/products/{$product->id}", $this->payload(['stock' => 11]))->assertSessionDoesntHaveErrors();
    }

    public function test_the_activity_page_lists_entries_with_their_actor(): void
    {
        $this->post('/products', $this->payload());

        $this->get('/activity')->assertOk()->assertSee('Desk Lamp')->assertSee('Mariam Hassan');
    }

    public function test_the_integrity_page_is_clean_then_flags_tampering(): void
    {
        $this->post('/products', $this->payload());
        $product = Product::sole();
        $this->put("/products/{$product->id}", $this->payload(['price' => '60.00']));

        $this->get('/integrity')->assertOk()->assertSee('Chain intact');

        DB::table('audit_logs')->where('event', 'updated')->update(['actor_name' => 'Somebody Else']);

        $this->get('/integrity')->assertOk()->assertSee('Chain broken')->assertSee('entry #2');
    }

    public function test_the_seeded_history_verifies_and_the_tamper_command_breaks_it(): void
    {
        $this->seed();

        $this->assertTrue(AuditLog::verify()->valid);
        $this->artisan('audit:verify')->assertExitCode(0);

        $this->artisan('demo:tamper')->assertExitCode(0);

        $this->artisan('audit:verify')->expectsOutputToContain('BROKEN at entry')->assertExitCode(1);
    }

    public function test_the_seed_attributes_changes_to_people_and_a_system_job(): void
    {
        $this->seed();

        $kinds = AuditEntry::query()->pluck('actor_kind')->unique()->sort()->values()->all();
        $this->assertSame(['system', 'user'], $kinds);
        $this->assertTrue(AuditEntry::query()->where('actor_name', 'nightly-stock-sync')->exists());
        $this->assertTrue(AuditEntry::query()->whereNotNull('ip_address')->exists());
    }
}
