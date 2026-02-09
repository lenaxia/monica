<?php

namespace Tests\Unit\Models;

use App\Models\Account;
use App\Models\Gift;
use App\Models\GiftState;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GiftStateTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_has_one_account()
    {
        $state = GiftState::factory()->create();

        $this->assertTrue($state->account()->exists());
    }

    /** @test */
    public function it_gets_the_default_label()
    {
        $giftState = GiftState::factory()->create([
            'label' => null,
            'label_translation_key' => 'template.label',
        ]);

        $this->assertEquals(
            'template.label',
            $giftState->label
        );
    }

    /** @test */
    public function it_gets_the_custom_label_if_defined()
    {
        $giftState = GiftState::factory()->create([
            'label' => 'this is the real label',
            'label_translation_key' => 'template.label',
        ]);

        $this->assertEquals(
            'this is the real label',
            $giftState->label
        );
    }

    /** @test */
    public function it_has_many_gifts()
    {
        $state = GiftState::factory()->create();
        $gift1 = Gift::factory()->create([
            'gift_state_id' => $state->id,
        ]);
        $gift2 = Gift::factory()->create([
            'gift_state_id' => $state->id,
        ]);

        $this->assertTrue($state->gifts()->exists());
        $this->assertCount(2, $state->gifts);
        $this->assertInstanceOf(Gift::class, $state->gifts->first());
        $this->assertEquals($gift1->id, $state->gifts->first()->id);
    }

    /** @test */
    public function it_can_be_ordered_by_position()
    {
        $account = Account::factory()->create();
        $state1 = GiftState::factory()->create([
            'account_id' => $account->id,
            'position' => 3,
        ]);
        $state2 = GiftState::factory()->create([
            'account_id' => $account->id,
            'position' => 1,
        ]);
        $state3 = GiftState::factory()->create([
            'account_id' => $account->id,
            'position' => 2,
        ]);

        $states = GiftState::where('account_id', $account->id)
            ->orderBy('position')
            ->get();

        $this->assertEquals($state2->id, $states[0]->id);
        $this->assertEquals($state3->id, $states[1]->id);
        $this->assertEquals($state1->id, $states[2]->id);
    }

    /** @test */
    public function it_is_scoped_to_account()
    {
        $account1 = Account::factory()->create();
        $account2 = Account::factory()->create();
        
        $state1 = GiftState::factory()->create([
            'account_id' => $account1->id,
        ]);
        $state2 = GiftState::factory()->create([
            'account_id' => $account2->id,
        ]);

        $account1States = GiftState::where('account_id', $account1->id)->get();
        $account2States = GiftState::where('account_id', $account2->id)->get();

        $this->assertCount(1, $account1States);
        $this->assertCount(1, $account2States);
        $this->assertEquals($state1->id, $account1States->first()->id);
        $this->assertEquals($state2->id, $account2States->first()->id);
    }

    /** @test */
    public function it_is_deleted_when_account_is_deleted()
    {
        $this->markTestSkipped('SQLite does not enforce foreign key cascades in test environment');
        
        $account = Account::factory()->create();
        $state = GiftState::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->assertDatabaseHas('gift_states', [
            'id' => $state->id,
        ]);

        $account->delete();

        $this->assertDatabaseMissing('gift_states', [
            'id' => $state->id,
        ]);
    }

    /** @test */
    public function it_allows_null_position()
    {
        $state = GiftState::factory()->create([
            'position' => null,
        ]);

        $this->assertNull($state->position);
        $this->assertDatabaseHas('gift_states', [
            'id' => $state->id,
            'position' => null,
        ]);
    }

    /** @test */
    public function it_supports_mass_assignment()
    {
        $account = Account::factory()->create();
        
        $state = GiftState::create([
            'account_id' => $account->id,
            'label' => 'Purchased',
            'label_translation_key' => 'gift.state.purchased',
            'position' => 1,
        ]);

        $this->assertInstanceOf(GiftState::class, $state);
        $this->assertEquals('Purchased', $state->label);
        $this->assertEquals('gift.state.purchased', $state->label_translation_key);
        $this->assertEquals(1, $state->position);
    }

    /** @test */
    public function it_has_inverse_relationship_from_account()
    {
        $account = Account::factory()->create();
        $state = GiftState::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->assertTrue($account->giftStates()->exists());
        $this->assertInstanceOf(GiftState::class, $account->giftStates->first());
        $this->assertEquals($state->id, $account->giftStates->first()->id);
    }

    /** @test */
    public function it_supports_multiple_states_per_account()
    {
        $account = Account::factory()->create();
        $state1 = GiftState::factory()->create([
            'account_id' => $account->id,
        ]);
        $state2 = GiftState::factory()->create([
            'account_id' => $account->id,
        ]);
        $state3 = GiftState::factory()->create([
            'account_id' => $account->id,
        ]);

        $states = GiftState::where('account_id', $account->id)->get();

        $this->assertCount(3, $states);
    }
}
