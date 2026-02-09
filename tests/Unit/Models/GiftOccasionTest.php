<?php

namespace Tests\Unit\Models;

use App\Models\Account;
use App\Models\Gift;
use App\Models\GiftOccasion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GiftOccasionTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_has_one_account()
    {
        $occasion = GiftOccasion::factory()->create();

        $this->assertTrue($occasion->account()->exists());
    }

    /** @test */
    public function it_gets_the_default_label()
    {
        $giftOccasion = GiftOccasion::factory()->create([
            'label' => null,
            'label_translation_key' => 'template.label',
        ]);

        $this->assertEquals(
            'template.label',
            $giftOccasion->label
        );
    }

    /** @test */
    public function it_gets_the_custom_label_if_defined()
    {
        $giftOccasion = GiftOccasion::factory()->create([
            'label' => 'this is the real label',
            'label_translation_key' => 'template.label',
        ]);

        $this->assertEquals(
            'this is the real label',
            $giftOccasion->label
        );
    }

    /** @test */
    public function it_has_many_gifts()
    {
        $occasion = GiftOccasion::factory()->create();
        $gift1 = Gift::factory()->create([
            'gift_occasion_id' => $occasion->id,
        ]);
        $gift2 = Gift::factory()->create([
            'gift_occasion_id' => $occasion->id,
        ]);

        $this->assertTrue($occasion->gifts()->exists());
        $this->assertCount(2, $occasion->gifts);
        $this->assertInstanceOf(Gift::class, $occasion->gifts->first());
        $this->assertEquals($gift1->id, $occasion->gifts->first()->id);
    }

    /** @test */
    public function it_can_be_ordered_by_position()
    {
        $account = Account::factory()->create();
        $occasion1 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'position' => 3,
        ]);
        $occasion2 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'position' => 1,
        ]);
        $occasion3 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'position' => 2,
        ]);

        $occasions = GiftOccasion::where('account_id', $account->id)
            ->orderBy('position')
            ->get();

        $this->assertEquals($occasion2->id, $occasions[0]->id);
        $this->assertEquals($occasion3->id, $occasions[1]->id);
        $this->assertEquals($occasion1->id, $occasions[2]->id);
    }

    /** @test */
    public function it_is_scoped_to_account()
    {
        $account1 = Account::factory()->create();
        $account2 = Account::factory()->create();
        
        $occasion1 = GiftOccasion::factory()->create([
            'account_id' => $account1->id,
        ]);
        $occasion2 = GiftOccasion::factory()->create([
            'account_id' => $account2->id,
        ]);

        $account1Occasions = GiftOccasion::where('account_id', $account1->id)->get();
        $account2Occasions = GiftOccasion::where('account_id', $account2->id)->get();

        $this->assertCount(1, $account1Occasions);
        $this->assertCount(1, $account2Occasions);
        $this->assertEquals($occasion1->id, $account1Occasions->first()->id);
        $this->assertEquals($occasion2->id, $account2Occasions->first()->id);
    }

    /** @test */
    public function it_is_deleted_when_account_is_deleted()
    {
        $this->markTestSkipped('SQLite does not enforce foreign key cascades in test environment');
        
        $account = Account::factory()->create();
        $occasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->assertDatabaseHas('gift_occasions', [
            'id' => $occasion->id,
        ]);

        $account->delete();

        $this->assertDatabaseMissing('gift_occasions', [
            'id' => $occasion->id,
        ]);
    }

    /** @test */
    public function it_allows_null_position()
    {
        $occasion = GiftOccasion::factory()->create([
            'position' => null,
        ]);

        $this->assertNull($occasion->position);
        $this->assertDatabaseHas('gift_occasions', [
            'id' => $occasion->id,
            'position' => null,
        ]);
    }

    /** @test */
    public function it_supports_mass_assignment()
    {
        $account = Account::factory()->create();
        
        $occasion = GiftOccasion::create([
            'account_id' => $account->id,
            'label' => 'Birthday',
            'label_translation_key' => 'gift.occasion.birthday',
            'position' => 1,
        ]);

        $this->assertInstanceOf(GiftOccasion::class, $occasion);
        $this->assertEquals('Birthday', $occasion->label);
        $this->assertEquals('gift.occasion.birthday', $occasion->label_translation_key);
        $this->assertEquals(1, $occasion->position);
    }

    /** @test */
    public function it_has_inverse_relationship_from_account()
    {
        $account = Account::factory()->create();
        $occasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->assertTrue($account->giftOccasions()->exists());
        $this->assertInstanceOf(GiftOccasion::class, $account->giftOccasions->first());
        $this->assertEquals($occasion->id, $account->giftOccasions->first()->id);
    }

    /** @test */
    public function it_supports_multiple_occasions_per_account()
    {
        $account = Account::factory()->create();
        $occasion1 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
        ]);
        $occasion2 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
        ]);
        $occasion3 = GiftOccasion::factory()->create([
            'account_id' => $account->id,
        ]);

        $occasions = GiftOccasion::where('account_id', $account->id)->get();

        $this->assertCount(3, $occasions);
    }
}
