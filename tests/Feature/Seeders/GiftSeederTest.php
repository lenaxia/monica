<?php

namespace Tests\Feature\Seeders;

use App\Models\Account;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use Database\Seeders\GiftOccasionSeeder;
use Database\Seeders\GiftStateSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GiftSeederTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function occasion_seeder_creates_default_occasions_for_account()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftOccasionSeeder();
        $seeder->run($account);
        
        $occasions = GiftOccasion::where('account_id', $account->id)->get();
        
        $this->assertGreaterThanOrEqual(5, $occasions->count());
        
        // Check for expected default occasions
        $labels = $occasions->pluck('label_translation_key')->toArray();
        $this->assertContains('gift.occasion.birthday', $labels);
        $this->assertContains('gift.occasion.christmas', $labels);
        $this->assertContains('gift.occasion.wedding', $labels);
    }

    /** @test */
    public function state_seeder_creates_default_states_for_account()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftStateSeeder();
        $seeder->run($account);
        
        $states = GiftState::where('account_id', $account->id)->get();
        
        $this->assertGreaterThanOrEqual(4, $states->count());
        
        // Check for expected default states
        $labels = $states->pluck('label_translation_key')->toArray();
        $this->assertContains('gift.state.idea', $labels);
        $this->assertContains('gift.state.purchased', $labels);
        $this->assertContains('gift.state.received', $labels);
        $this->assertContains('gift.state.given', $labels);
    }

    /** @test */
    public function occasion_seeder_sets_positions_correctly()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftOccasionSeeder();
        $seeder->run($account);
        
        $occasions = GiftOccasion::where('account_id', $account->id)->orderBy('position')->get();
        
        // Verify positions are sequential
        $positions = $occasions->pluck('position')->toArray();
        $this->assertEquals(range(1, count($positions)), $positions);
    }

    /** @test */
    public function state_seeder_sets_positions_correctly()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftStateSeeder();
        $seeder->run($account);
        
        $states = GiftState::where('account_id', $account->id)->orderBy('position')->get();
        
        // Verify positions are sequential
        $positions = $states->pluck('position')->toArray();
        $this->assertEquals(range(1, count($positions)), $positions);
    }

    /** @test */
    public function occasion_seeder_does_not_duplicate_entries_when_run_multiple_times()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftOccasionSeeder();
        $seeder->run($account);
        $firstCount = GiftOccasion::where('account_id', $account->id)->count();
        
        // Run again
        $seeder->run($account);
        $secondCount = GiftOccasion::where('account_id', $account->id)->count();
        
        $this->assertEquals($firstCount, $secondCount);
    }

    /** @test */
    public function state_seeder_does_not_duplicate_entries_when_run_multiple_times()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftStateSeeder();
        $seeder->run($account);
        $firstCount = GiftState::where('account_id', $account->id)->count();
        
        // Run again
        $seeder->run($account);
        $secondCount = GiftState::where('account_id', $account->id)->count();
        
        $this->assertEquals($firstCount, $secondCount);
    }

    /** @test */
    public function occasions_are_isolated_per_account()
    {
        $account1 = Account::factory()->create();
        $account2 = Account::factory()->create();
        
        $seeder = new GiftOccasionSeeder();
        $seeder->run($account1);
        $seeder->run($account2);
        
        $account1Occasions = GiftOccasion::where('account_id', $account1->id)->get();
        $account2Occasions = GiftOccasion::where('account_id', $account2->id)->get();
        
        $this->assertNotEmpty($account1Occasions);
        $this->assertNotEmpty($account2Occasions);
        $this->assertNotEquals($account1Occasions->pluck('id'), $account2Occasions->pluck('id'));
    }

    /** @test */
    public function states_are_isolated_per_account()
    {
        $account1 = Account::factory()->create();
        $account2 = Account::factory()->create();
        
        $seeder = new GiftStateSeeder();
        $seeder->run($account1);
        $seeder->run($account2);
        
        $account1States = GiftState::where('account_id', $account1->id)->get();
        $account2States = GiftState::where('account_id', $account2->id)->get();
        
        $this->assertNotEmpty($account1States);
        $this->assertNotEmpty($account2States);
        $this->assertNotEquals($account1States->pluck('id'), $account2States->pluck('id'));
    }

    /** @test */
    public function seeder_creates_occasions_with_all_required_fields()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftOccasionSeeder();
        $seeder->run($account);
        
        $occasions = GiftOccasion::where('account_id', $account->id)->get();
        
        foreach ($occasions as $occasion) {
            $this->assertNotNull($occasion->account_id);
            $this->assertNotNull($occasion->label_translation_key);
            $this->assertNotNull($occasion->position);
        }
    }

    /** @test */
    public function seeder_creates_states_with_all_required_fields()
    {
        $account = Account::factory()->create();
        
        $seeder = new GiftStateSeeder();
        $seeder->run($account);
        
        $states = GiftState::where('account_id', $account->id)->get();
        
        foreach ($states as $state) {
            $this->assertNotNull($state->account_id);
            $this->assertNotNull($state->label_translation_key);
            $this->assertNotNull($state->position);
        }
    }
}
