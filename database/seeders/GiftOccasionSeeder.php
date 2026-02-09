<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\GiftOccasion;
use Illuminate\Database\Seeder;

class GiftOccasionSeeder extends Seeder
{
    /**
     * Run the seeder for a specific account.
     *
     * @param Account $account
     * @return void
     */
    public function run(Account $account): void
    {
        $occasions = [
            ['label_translation_key' => 'gift.occasion.birthday', 'position' => 1],
            ['label_translation_key' => 'gift.occasion.christmas', 'position' => 2],
            ['label_translation_key' => 'gift.occasion.wedding', 'position' => 3],
            ['label_translation_key' => 'gift.occasion.anniversary', 'position' => 4],
            ['label_translation_key' => 'gift.occasion.graduation', 'position' => 5],
            ['label_translation_key' => 'gift.occasion.holiday', 'position' => 6],
            ['label_translation_key' => 'gift.occasion.thank_you', 'position' => 7],
            ['label_translation_key' => 'gift.occasion.housewarming', 'position' => 8],
            ['label_translation_key' => 'gift.occasion.baby_shower', 'position' => 9],
            ['label_translation_key' => 'gift.occasion.other', 'position' => 10],
        ];

        foreach ($occasions as $occasion) {
            // Check if already exists to prevent duplicates
            $exists = GiftOccasion::where('account_id', $account->id)
                ->where('label_translation_key', $occasion['label_translation_key'])
                ->exists();

            if (!$exists) {
                GiftOccasion::create([
                    'account_id' => $account->id,
                    'label' => null,
                    'label_translation_key' => $occasion['label_translation_key'],
                    'position' => $occasion['position'],
                ]);
            }
        }
    }
}
