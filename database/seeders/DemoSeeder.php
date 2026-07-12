<?php

namespace Database\Seeders;

use App\Models\Link;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo account for reviewers: demo@quickpay.dev / demo-password.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var User $user */
        $user = User::query()->firstOrCreate(
            ['email' => 'demo@quickpay.dev'],
            ['name' => 'Демо Пользователь', 'password' => 'demo-password'],
        );

        if ($user->links()->exists()) {
            return;
        }

        Link::factory()->for($user)->create([
            'original_url' => 'https://laravel.com/docs/13.x/queues#dispatching-jobs',
            'clicks_count' => 128,
            'last_visited_at' => now()->subMinutes(12),
        ]);

        Link::factory()->for($user)->expiringAt(now()->addDays(2))->create([
            'original_url' => 'https://github.com/quickpay/quicklink/releases/tag/v1.0.0',
            'clicks_count' => 12,
            'last_visited_at' => now()->subHours(3),
        ]);

        Link::factory()->for($user)->expired()->create([
            'original_url' => 'https://quickpay.example.com/promo/summer-2026',
            'clicks_count' => 7,
            'last_visited_at' => now()->subDays(2),
        ]);
    }
}
