<?php

namespace Database\Seeders;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Facades\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mariam = User::create(['name' => 'Mariam Hassan', 'email' => 'mariam@example.test', 'password' => bcrypt('password')]);
        $omar = User::create(['name' => 'Omar Khaled', 'email' => 'omar@example.test', 'password' => bcrypt('password')]);
        $nour = User::create(['name' => 'Nour Adel', 'email' => 'nour@example.test', 'password' => bcrypt('password')]);

        $as = fn (User $user, string $ip, string $agent) => Actor::fromUser($user, $ip, $agent, ['name'])
            ->withRequest($ip, $agent);

        $mac = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 Version/17.5 Safari/605.1.15';
        $win = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36';
        $ios = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148';

        $lamp = null;
        AuditLog::as($as($mariam, '41.32.18.204', $mac), function () use (&$lamp) {
            $lamp = Product::create(['name' => 'Desk Lamp', 'sku' => 'LMP-100', 'price' => 49.00, 'stock' => 120, 'status' => 'draft', 'notes' => 'Waiting for photos.']);
            Product::create(['name' => 'Oak Shelf', 'sku' => 'SHF-210', 'price' => 180.00, 'stock' => 14, 'status' => 'active']);
            Product::create(['name' => 'Linen Cushion', 'sku' => 'CSH-030', 'price' => 22.50, 'stock' => 300, 'status' => 'active']);
        });

        AuditLog::as($as($omar, '102.40.77.9', $win), function () use ($lamp) {
            $lamp->update(['price' => 54.00, 'status' => 'active']);
            $lamp->update(['stock' => 96, 'notes' => 'Photos approved.']);
        });

        $cushion = Product::where('sku', 'CSH-030')->first();
        AuditLog::as($as($nour, '156.200.5.61', $ios), function () use ($cushion, $lamp) {
            $cushion->update(['price' => 19.90]);
            $lamp->update(['price' => 52.00]);
            Product::create(['name' => 'Ceramic Mug', 'sku' => 'MUG-007', 'price' => 9.50, 'stock' => 0, 'status' => 'draft'])->delete();
        });

        AuditLog::as('nightly-stock-sync', function () use ($lamp) {
            $lamp->update(['stock' => 88]);
            Product::where('sku', 'SHF-210')->first()->update(['stock' => 11]);
        });
    }
}
