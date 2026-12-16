<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'demo@khata.app')->exists()) {
            return;
        }

        $user = User::create([
            'name'     => 'Demo',
            'email'    => 'demo@khata.app',
            'password' => 'demo-password-123',
        ]);

        $cats = [];
        foreach (['Food', 'Transport', 'Rent', 'Cloths', 'Utilities', 'Entertainment'] as $name) {
            $cats[$name] = $user->categories()->create(['name' => $name]);
        }

        // [category, rupees, note, day of month]
        $rows = [
            ['Rent', 12000, 'Monthly rent', 1],
            ['Food', 320, 'Lunch', 2],
            ['Transport', 180, 'Auto', 3],
            ['Utilities', 1850, 'Electricity bill', 4],
            ['Food', 540, 'Groceries', 5],
            ['Transport', 650, 'Fuel', 8],
            ['Food', 260, 'Dinner', 9],
            ['Cloths', 2400, 'Shirt', 11],
            ['Entertainment', 499, 'Movie', 12],
            ['Food', 410, 'Cafe', 14],
        ];

        foreach ([0, 1] as $monthsBack) {
            $base = now()->subMonthsNoOverflow($monthsBack)->startOfMonth();

            foreach ($rows as [$cat, $rupees, $note, $day]) {
                $date = $base->copy()->addDays($day - 1);
                if ($date->isFuture()) {
                    continue;
                }

                $factor = $monthsBack === 1 ? 1.15 : 1; // last month a bit higher
                $user->expenses()->create([
                    'category_id' => $cats[$cat]->id,
                    'amount'      => (int) round($rupees * $factor * 100),
                    'note'        => $note,
                    'spent_on'    => $date->toDateString(),
                ]);
            }
        }
    }
}