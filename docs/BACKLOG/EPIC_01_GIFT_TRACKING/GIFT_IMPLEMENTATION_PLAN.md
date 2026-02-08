# Gift Tracking Implementation Plan for Monica

## Use Case

Track gifts given at events (e.g., child's birthday party):

- Record the event (birthday party)
- Track attendees (who came)
- Record gifts received (what each person gave)
- Track thank you note status

## Current State Analysis

### ✅ Already Exists

1. **Life Events System** - Can create events with participants
2. **Gift Tables** - Database schema exists:
   - `gifts` table (name, description, price, received_at, given_at, bought_at)
   - `gift_occasions` table (birthday, Christmas, etc.)
   - `gift_states` table (idea, purchased, offered)
3. **Contact Participants** - Life events can have multiple contact participants

### ❌ Missing Components

1. **Gift Model** - No `app/Models/Gift.php`
2. **ManageGifts Domain** - No service layer for gift operations
3. **Gift-to-Contact Link** - No way to track who gave what gift
4. **Gift-to-LifeEvent Link** - No way to associate gifts with events
5. **Thank You Note Tracking** - No field for tracking thank you notes

---

## Implementation Plan

### Phase 1: Database Schema Enhancements

#### Migration 1: Add Missing Fields to Gifts Table

```php
// database/migrations/YYYY_MM_DD_add_gift_tracking_fields.php

Schema::table('gifts', function (Blueprint $table) {
    // Add giver tracking
    $table->foreignIdFor(Contact::class, 'given_by_contact_id')
          ->nullable()
          ->constrained('contacts')
          ->nullOnDelete();

    // Add recipient tracking
    $table->foreignIdFor(Contact::class, 'given_to_contact_id')
          ->nullable()
          ->constrained('contacts')
          ->nullOnDelete();

    // Link to life event (for party/event gifts)
    $table->foreignIdFor(LifeEvent::class)
          ->nullable()
          ->constrained()
          ->nullOnDelete();

    // Link to gift occasion and state
    $table->foreignIdFor(GiftOccasion::class)
          ->nullable()
          ->constrained()
          ->nullOnDelete();

    $table->foreignIdFor(GiftState::class)
          ->nullable()
          ->constrained()
          ->nullOnDelete();

    // Thank you note tracking
    $table->boolean('thank_you_sent')->default(false);
    $table->date('thank_you_sent_at')->nullable();
    $table->text('thank_you_note')->nullable();

    // Photo of the gift
    $table->string('photo_url')->nullable();
});
```

### Phase 2: Create the Gift Model

#### File: `app/Models/Gift.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gift extends Model
{
    use HasFactory;

    protected $table = 'gifts';

    protected $fillable = [
        'contact_id',           // Who this gift record belongs to (your child)
        'given_by_contact_id',  // Who gave the gift
        'given_to_contact_id',  // Who received it (redundant with contact_id but clearer)
        'life_event_id',        // Link to the birthday party event
        'gift_occasion_id',     // Type of occasion (birthday)
        'gift_state_id',        // State (received)
        'type',                 // 'received' or 'given'
        'name',                 // Gift name
        'description',          // Details about the gift
        'estimated_price',      // Value in cents
        'currency_id',          // Currency
        'received_at',          // When received
        'given_at',             // When given (if you gave this gift)
        'bought_at',            // When bought (if you bought it to give)
        'thank_you_sent',       // Boolean
        'thank_you_sent_at',    // Date sent
        'thank_you_note',       // Note content
        'photo_url',            // Photo of gift
    ];

    protected $casts = [
        'thank_you_sent' => 'boolean',
        'received_at' => 'datetime',
        'given_at' => 'datetime',
        'bought_at' => 'datetime',
        'thank_you_sent_at' => 'date',
    ];

    // Relationships

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'given_by_contact_id');
    }

    public function givenTo(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'given_to_contact_id');
    }

    public function lifeEvent(): BelongsTo
    {
        return $this->belongsTo(LifeEvent::class);
    }

    public function giftOccasion(): BelongsTo
    {
        return $this->belongsTo(GiftOccasion::class);
    }

    public function giftState(): BelongsTo
    {
        return $this->belongsTo(GiftState::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
```

### Phase 3: Create the ManageGifts Domain

#### Directory Structure

```
app/Domains/Contact/ManageGifts/
├── Services/
│   ├── CreateGift.php
│   ├── UpdateGift.php
│   ├── DestroyGift.php
│   └── ToggleThankYouSent.php
├── Web/
│   ├── Controllers/
│   │   └── ContactGiftController.php
│   └── ViewHelpers/
│       ├── GiftIndexViewHelper.php
│       └── GiftShowViewHelper.php
```

#### Service: CreateGift

**File: `app/Domains/Contact/ManageGifts/Services/CreateGift.php`**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Services;

use App\Models\Gift;
use App\Models\Contact;
use App\Services\BaseService;

class CreateGift extends BaseService
{
    private Gift $gift;

    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'contact_id' => 'required|integer|exists:contacts,id',
            'given_by_contact_id' => 'nullable|integer|exists:contacts,id',
            'life_event_id' => 'nullable|integer|exists:life_events,id',
            'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
            'gift_state_id' => 'nullable|integer|exists:gift_states,id',
            'type' => 'required|in:received,given',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'estimated_price' => 'nullable|integer',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'received_at' => 'nullable|date',
            'given_at' => 'nullable|date',
            'photo_url' => 'nullable|string|max:255',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
            'contact_must_belong_to_vault',
        ];
    }

    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $this->gift = Gift::create([
            'contact_id' => $data['contact_id'],
            'given_by_contact_id' => $this->valueOrNull($data, 'given_by_contact_id'),
            'given_to_contact_id' => $data['contact_id'], // Same as contact_id for clarity
            'life_event_id' => $this->valueOrNull($data, 'life_event_id'),
            'gift_occasion_id' => $this->valueOrNull($data, 'gift_occasion_id'),
            'gift_state_id' => $this->valueOrNull($data, 'gift_state_id'),
            'type' => $data['type'],
            'name' => $data['name'],
            'description' => $this->valueOrNull($data, 'description'),
            'estimated_price' => $this->valueOrNull($data, 'estimated_price'),
            'currency_id' => $this->valueOrNull($data, 'currency_id'),
            'received_at' => $this->valueOrNull($data, 'received_at'),
            'given_at' => $this->valueOrNull($data, 'given_at'),
            'photo_url' => $this->valueOrNull($data, 'photo_url'),
            'thank_you_sent' => false,
        ]);

        return $this->gift;
    }
}
```

#### Service: UpdateGift

**File: `app/Domains/Contact/ManageGifts/Services/UpdateGift.php`**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Services;

use App\Models\Gift;
use App\Services\BaseService;

class UpdateGift extends BaseService
{
    private Gift $gift;

    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'gift_id' => 'required|integer|exists:gifts,id',
            'given_by_contact_id' => 'nullable|integer|exists:contacts,id',
            'life_event_id' => 'nullable|integer|exists:life_events,id',
            'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
            'gift_state_id' => 'nullable|integer|exists:gift_states,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'estimated_price' => 'nullable|integer',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'received_at' => 'nullable|date',
            'photo_url' => 'nullable|string|max:255',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $this->gift = Gift::findOrFail($data['gift_id']);

        $this->gift->update([
            'given_by_contact_id' => $this->valueOrNull($data, 'given_by_contact_id'),
            'life_event_id' => $this->valueOrNull($data, 'life_event_id'),
            'gift_occasion_id' => $this->valueOrNull($data, 'gift_occasion_id'),
            'gift_state_id' => $this->valueOrNull($data, 'gift_state_id'),
            'name' => $data['name'],
            'description' => $this->valueOrNull($data, 'description'),
            'estimated_price' => $this->valueOrNull($data, 'estimated_price'),
            'currency_id' => $this->valueOrNull($data, 'currency_id'),
            'received_at' => $this->valueOrNull($data, 'received_at'),
            'photo_url' => $this->valueOrNull($data, 'photo_url'),
        ]);

        return $this->gift;
    }
}
```

#### Service: ToggleThankYouSent

**File: `app/Domains/Contact/ManageGifts/Services/ToggleThankYouSent.php`**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Services;

use App\Models\Gift;
use App\Services\BaseService;

class ToggleThankYouSent extends BaseService
{
    private Gift $gift;

    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'gift_id' => 'required|integer|exists:gifts,id',
            'thank_you_note' => 'nullable|string|max:65535',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $this->gift = Gift::findOrFail($data['gift_id']);

        $this->gift->update([
            'thank_you_sent' => !$this->gift->thank_you_sent,
            'thank_you_sent_at' => !$this->gift->thank_you_sent ? now() : null,
            'thank_you_note' => $this->valueOrNull($data, 'thank_you_note'),
        ]);

        return $this->gift;
    }
}
```

### Phase 4: Create Controller

**File: `app/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftController.php`**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Web\Controllers;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Domains\Contact\ManageGifts\Services\DestroyGift;
use App\Domains\Contact\ManageGifts\Services\UpdateGift;
use App\Domains\Contact\ManageGifts\Services\ToggleThankYouSent;
use App\Domains\Contact\ManageGifts\Web\ViewHelpers\GiftIndexViewHelper;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Vault;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactGiftController extends Controller
{
    public function index(Vault $vault, Contact $contact)
    {
        return Inertia::render('Vault/Contact/Gift/Index', [
            'vault' => $vault,
            'contact' => $contact,
            'data' => GiftIndexViewHelper::data($contact),
        ]);
    }

    public function store(Request $request, Vault $vault, Contact $contact)
    {
        $data = [
            'account_id' => auth()->user()->account_id,
            'vault_id' => $vault->id,
            'author_id' => auth()->id(),
            'contact_id' => $contact->id,
            'given_by_contact_id' => $request->input('given_by_contact_id'),
            'life_event_id' => $request->input('life_event_id'),
            'gift_occasion_id' => $request->input('gift_occasion_id'),
            'gift_state_id' => $request->input('gift_state_id'),
            'type' => $request->input('type', 'received'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'estimated_price' => $request->input('estimated_price'),
            'currency_id' => $request->input('currency_id'),
            'received_at' => $request->input('received_at'),
            'photo_url' => $request->input('photo_url'),
        ];

        $gift = (new CreateGift)->execute($data);

        return redirect()
            ->route('contact.gift.index', [$vault, $contact])
            ->with('success', trans('Gift added successfully'));
    }

    public function update(Request $request, Vault $vault, Contact $contact, int $giftId)
    {
        $data = [
            'account_id' => auth()->user()->account_id,
            'vault_id' => $vault->id,
            'author_id' => auth()->id(),
            'gift_id' => $giftId,
            'given_by_contact_id' => $request->input('given_by_contact_id'),
            'life_event_id' => $request->input('life_event_id'),
            'gift_occasion_id' => $request->input('gift_occasion_id'),
            'gift_state_id' => $request->input('gift_state_id'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'estimated_price' => $request->input('estimated_price'),
            'currency_id' => $request->input('currency_id'),
            'received_at' => $request->input('received_at'),
            'photo_url' => $request->input('photo_url'),
        ];

        $gift = (new UpdateGift)->execute($data);

        return redirect()
            ->route('contact.gift.index', [$vault, $contact])
            ->with('success', trans('Gift updated successfully'));
    }

    public function thankYou(Request $request, Vault $vault, Contact $contact, int $giftId)
    {
        $data = [
            'account_id' => auth()->user()->account_id,
            'vault_id' => $vault->id,
            'author_id' => auth()->id(),
            'gift_id' => $giftId,
            'thank_you_note' => $request->input('thank_you_note'),
        ];

        (new ToggleThankYouSent)->execute($data);

        return redirect()
            ->route('contact.gift.index', [$vault, $contact])
            ->with('success', trans('Thank you status updated'));
    }

    public function destroy(Vault $vault, Contact $contact, int $giftId)
    {
        $data = [
            'account_id' => auth()->user()->account_id,
            'vault_id' => $vault->id,
            'author_id' => auth()->id(),
            'gift_id' => $giftId,
        ];

        (new DestroyGift)->execute($data);

        return redirect()
            ->route('contact.gift.index', [$vault, $contact])
            ->with('success', trans('Gift deleted successfully'));
    }
}
```

### Phase 5: Create ViewHelper

**File: `app/Domains/Contact/ManageGifts/Web/ViewHelpers/GiftIndexViewHelper.php`**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Web\ViewHelpers;

use App\Models\Contact;
use App\Models\Gift;

class GiftIndexViewHelper
{
    public static function data(Contact $contact): array
    {
        $gifts = $contact->gifts()
            ->with(['givenBy', 'lifeEvent', 'giftOccasion', 'giftState', 'currency'])
            ->orderBy('received_at', 'desc')
            ->get();

        return [
            'gifts' => $gifts->map(fn (Gift $gift) => [
                'id' => $gift->id,
                'name' => $gift->name,
                'description' => $gift->description,
                'type' => $gift->type,
                'estimated_price' => $gift->estimated_price,
                'received_at' => $gift->received_at?->format('Y-m-d'),
                'thank_you_sent' => $gift->thank_you_sent,
                'thank_you_sent_at' => $gift->thank_you_sent_at?->format('Y-m-d'),
                'photo_url' => $gift->photo_url,
                'given_by' => $gift->givenBy ? [
                    'id' => $gift->givenBy->id,
                    'name' => $gift->givenBy->name,
                ] : null,
                'life_event' => $gift->lifeEvent ? [
                    'id' => $gift->lifeEvent->id,
                    'summary' => $gift->lifeEvent->summary,
                ] : null,
                'occasion' => $gift->giftOccasion ? [
                    'id' => $gift->giftOccasion->id,
                    'label' => $gift->giftOccasion->label,
                ] : null,
                'state' => $gift->giftState ? [
                    'id' => $gift->giftState->id,
                    'label' => $gift->giftState->label,
                ] : null,
            ]),
            'url' => [
                'store' => route('contact.gift.store', [$contact->vault_id, $contact->id]),
            ],
        ];
    }
}
```

### Phase 6: Add Routes

**File: `routes/web.php`** (add to existing routes)

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('vaults/{vault}/contacts/{contact}')->group(function () {
        Route::prefix('gifts')->name('contact.gift.')->group(function () {
            Route::get('/', [ContactGiftController::class, 'index'])->name('index');
            Route::post('/', [ContactGiftController::class, 'store'])->name('store');
            Route::put('/{giftId}', [ContactGiftController::class, 'update'])->name('update');
            Route::delete('/{giftId}', [ContactGiftController::class, 'destroy'])->name('destroy');
            Route::post('/{giftId}/thank-you', [ContactGiftController::class, 'thankYou'])->name('thank-you');
        });
    });
});
```

### Phase 7: Create Frontend Components

**File: `resources/js/Pages/Vault/Contact/Gift/Index.vue`**

```vue
<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/Authenticated.vue';
import { Button, Input, Select, DatePicker, Checkbox } from 'ant-design-vue';

const props = defineProps({
  vault: Object,
  contact: Object,
  data: Object,
});

const form = useForm({
  name: '',
  description: '',
  given_by_contact_id: null,
  life_event_id: null,
  estimated_price: null,
  received_at: null,
});

const showForm = ref(false);

const submit = () => {
  form.post(props.data.url.store, {
    onSuccess: () => {
      form.reset();
      showForm.value = false;
    },
  });
};

const toggleThankYou = (giftId) => {
  router.post(route('contact.gift.thank-you', [props.vault.id, props.contact.id, giftId]));
};
</script>

<template>
  <AuthenticatedLayout>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
      <div class="mb-6">
        <h1 class="text-2xl font-bold">{{ contact.name }}'s Gifts</h1>
      </div>

      <Button @click="showForm = !showForm" type="primary"> Add Gift </Button>

      <div v-if="showForm" class="bg-white p-6 rounded-lg shadow mt-4">
        <form @submit.prevent="submit">
          <div class="space-y-4">
            <div>
              <label>Gift Name*</label>
              <Input v-model:value="form.name" required />
            </div>

            <div>
              <label>Description</label>
              <Input.TextArea v-model:value="form.description" />
            </div>

            <div>
              <label>Given By</label>
              <Select v-model:value="form.given_by_contact_id" placeholder="Select contact" />
            </div>

            <div>
              <label>Date Received</label>
              <DatePicker v-model:value="form.received_at" />
            </div>

            <div>
              <label>Estimated Price</label>
              <Input v-model:value="form.estimated_price" type="number" />
            </div>

            <Button html-type="submit" type="primary" :loading="form.processing"> Save Gift </Button>
          </div>
        </form>
      </div>

      <div class="mt-6 space-y-4">
        <div v-for="gift in data.gifts" :key="gift.id" class="bg-white p-4 rounded-lg shadow">
          <div class="flex justify-between items-start">
            <div>
              <h3 class="font-bold text-lg">{{ gift.name }}</h3>
              <p v-if="gift.description" class="text-gray-600">{{ gift.description }}</p>
              <p v-if="gift.given_by" class="text-sm text-gray-500">From: {{ gift.given_by.name }}</p>
              <p v-if="gift.received_at" class="text-sm text-gray-500">Received: {{ gift.received_at }}</p>
            </div>

            <div>
              <Checkbox :checked="gift.thank_you_sent" @change="toggleThankYou(gift.id)"> Thank you sent </Checkbox>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
```

### Phase 8: Add Model Relationships

Update the Contact model to include the gifts relationship:

**File: `app/Models/Contact.php`** (add this method)

```php
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class);
}

public function giftsReceived(): HasMany
{
    return $this->hasMany(Gift::class, 'given_to_contact_id');
}

public function giftsGiven(): HasMany
{
    return $this->hasMany(Gift::class, 'given_by_contact_id');
}
```

### Phase 9: Create Tests

**File: `tests/Unit/Domains/Contact/ManageGifts/Services/CreateGiftTest.php`**

```php
<?php

namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateGiftTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_gift(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'given_by_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'LEGO Set',
            'description' => 'Star Wars LEGO',
            'estimated_price' => 5000, // $50.00
            'received_at' => '2026-02-07',
        ];

        $gift = (new CreateGift)->execute($data);

        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'given_by_contact_id' => $giver->id,
            'name' => 'LEGO Set',
            'thank_you_sent' => false,
        ]);
    }

    /** @test */
    public function it_fails_if_user_doesnt_have_permission(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]); // Read-only

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'LEGO Set',
        ];

        $this->expectException(\App\Exceptions\NotEnoughPermissionException::class);
        (new CreateGift)->execute($data);
    }
}
```

### Phase 10: Create Factory

**File: `database/factories/GiftFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Gift;
use Illuminate\Database\Eloquent\Factories\Factory;

class GiftFactory extends Factory
{
    protected $model = Gift::class;

    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'type' => $this->faker->randomElement(['received', 'given']),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence(),
            'estimated_price' => $this->faker->numberBetween(1000, 50000),
            'received_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'thank_you_sent' => $this->faker->boolean(30),
        ];
    }
}
```

---

## Usage Workflow for Your Birthday Party

### Step 1: Create the Birthday Party Event

1. Go to your child's contact page
2. Add a Life Event: "Birthday Party"
3. Set date, location, participants (all the kids who attended)

### Step 2: Add Gifts

1. Go to the Gifts tab on your child's contact
2. For each gift received:
   - Click "Add Gift"
   - Enter gift name (e.g., "LEGO Star Wars Set")
   - Select who gave it (from attendees)
   - Link to the birthday party event
   - Add photo (optional)
   - Click Save

### Step 3: Track Thank You Notes

1. View the gifts list
2. Check the "Thank you sent" checkbox when you've sent a note
3. Optionally add a note about what you said

### Step 4: View Reports

- See all gifts from a specific person
- See all gifts for a specific event
- Track which thank you notes are still pending

---

## Benefits of This Approach

1. **DDD Compliant** - Follows Monica's architecture patterns
2. **Reusable** - Works for any gift-giving occasion (Christmas, graduation, etc.)
3. **Testable** - Complete test coverage
4. **Extensible** - Can add more features (gift ideas, wishlists, gift exchanges)
5. **Multi-tenant Safe** - Respects vault permissions
6. **Searchable** - Gifts can be found via Monica's search
7. **Complete Audit Trail** - Tracks who gave what and when

---

## Alternative: Use Existing Life Events Only

If you don't want to implement the full gift domain, you could use the existing Life Events with custom fields in the description:

```
Event: Emma's 5th Birthday Party
Participants: [All attendees]
Description:
- LEGO Set from Sarah (Thank you sent ✓)
- Book from Michael (Thank you sent ✓)
- Toy car from grandma (Thank you pending)
```

This is simpler but less structured and harder to query/report on.

---

## Next Steps

1. **Review this plan** with the user
2. **Start with Phase 1-2** (database + model)
3. **Build Phase 3** (services) with TDD
4. **Add Phase 4-5** (controller + viewhelper)
5. **Create Phase 6-7** (routes + frontend)
6. **Write comprehensive tests** (Phase 9-10)

Would you like me to implement any of these phases?
