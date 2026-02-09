<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\GiftState;
use Illuminate\Database\Seeder;

class GiftStateSeeder extends Seeder
{
    /**
     * Run the seeder for a specific account.
     *
     * @param Account $account
     * @return void
     */
    public function run(Account $account): void
    {
        $states = [
            ['label_translation_key' => 'gift.state.idea', 'position' => 1],
            ['label_translation_key' => 'gift.state.purchased', 'position' => 2],
            ['label_translation_key' => 'gift.state.wrapped', 'position' => 3],
            ['label_translation_key' => 'gift.state.received', 'position' => 4],
            ['label_translation_key' => 'gift.state.given', 'position' => 5],
        ];

        foreach ($states as $state) {
            // Check if already exists to prevent duplicates
            $exists = GiftState::where('account_id', $account->id)
                ->where('label_translation_key', $state['label_translation_key'])
                ->exists();

            if (!$exists) {
                GiftState::create([
                    'account_id' => $account->id,
                    'label' => null,
                    'label_translation_key' => $state['label_translation_key'],
                    'position' => $state['position'],
                ]);
            }
        }
    }
}
