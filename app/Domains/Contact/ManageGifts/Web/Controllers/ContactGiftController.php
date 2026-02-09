<?php

declare(strict_types=1);

namespace App\Domains\Contact\ManageGifts\Web\Controllers;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Domains\Contact\ManageGifts\Services\DestroyGift;
use App\Domains\Contact\ManageGifts\Services\ToggleThankYouSent;
use App\Domains\Contact\ManageGifts\Services\UpdateGift;
use App\Domains\Contact\ManageGifts\Web\ViewHelpers\ModuleGiftViewHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\VaultResource;
use App\Models\Contact;
use App\Models\Vault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ContactGiftController extends Controller
{
    /**
     * Display list of gifts for a contact.
     * Handles both Inertia (initial page load) and AJAX (pagination) requests.
     */
    public function index(Request $request, string $vaultId, string $contactId): InertiaResponse|JsonResponse
    {
        $vault = Vault::findOrFail($vaultId);
        $contact = Contact::findOrFail($contactId);
        $user = Auth::user();

        $perPage = (int) $request->query('per_page', 15);
        $occasionFilter = $request->has('occasion') ? (int) $request->query('occasion') : null;

        $data = ModuleGiftViewHelper::data($contact, $user, $perPage, $occasionFilter);

        // If this is an AJAX request (pagination), return JSON
        if ($request->wantsJson() || $request->expectsJson() || $request->query('cursor') !== null) {
            return response()->json($data);
        }

        // Otherwise, return Inertia response (initial page load)
        return Inertia::render('Vault/Contact/Gifts/Index', [
            'layoutData' => [
                'vault' => new VaultResource($vault),
            ],
            'data' => $data,
        ]);
    }

    /**
     * Store a new gift.
     */
    public function store(Request $request, string $vaultId, string $contactId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'author_id' => Auth::id(),
            'contact_id' => $contactId,
            'giver_contact_id' => $request->input('giver_contact_id'),
            'recipient_contact_id' => $request->input('recipient_contact_id'),
            'life_event_id' => $request->input('life_event_id'),
            'gift_occasion_id' => $request->input('gift_occasion_id'),
            'gift_state_id' => $request->input('gift_state_id'),
            'type' => $request->input('type', 'received'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'estimated_price' => $request->input('estimated_price'),
            'currency_id' => $request->input('currency_id'),
            'received_at' => $request->input('received_at'),
            'given_at' => $request->input('given_at'),
            'bought_at' => $request->input('bought_at'),
            'is_an_idea' => $request->boolean('is_an_idea', false),
            'url' => $request->input('url'),
            'photo_url' => $request->input('photo_url'),
        ];

        $gift = (new CreateGift)->execute($data);

        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
        ], 201);
    }

    /**
     * Update an existing gift.
     */
    public function update(
        Request $request,
        string $vaultId,
        string $contactId,
        int $giftId
    ): JsonResponse {
        // Security: Explicitly exclude 'type' from allowed fields
        // The type field is disabled in the frontend, but attackers could bypass this
        $data = array_merge(
            [
                'account_id' => Auth::user()->account_id,
                'vault_id' => $vaultId,
                'author_id' => Auth::id(),
                'gift_id' => $giftId,
            ],
            $request->only([
                'giver_contact_id',
                'recipient_contact_id',
                'life_event_id',
                'gift_occasion_id',
                'gift_state_id',
                'name',
                'description',
                'estimated_price',
                'currency_id',
                'received_at',
                'given_at',
                'bought_at',
                'url',
                'photo_url',
            ])
        );

        // Handle boolean separately since it needs special processing
        if ($request->has('is_an_idea')) {
            $data['is_an_idea'] = $request->boolean('is_an_idea');
        }

        // Additional security check: if 'type' somehow made it through, add it so validation can reject it
        if ($request->has('type')) {
            $data['type'] = $request->input('type');
        }

        $gift = (new UpdateGift)->execute($data);

        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
        ], 200);
    }

    /**
     * Toggle thank you sent status.
     */
    public function thankYou(
        Request $request,
        string $vaultId,
        string $contactId,
        int $giftId
    ): JsonResponse {
        $data = [
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'author_id' => Auth::id(),
            'gift_id' => $giftId,
            'thank_you_note' => $request->input('thank_you_note'),
        ];

        $gift = (new ToggleThankYouSent)->execute($data);

        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => [
                'id' => $gift->id,
                'thank_you_sent' => $gift->thank_you_sent,
                'thank_you_sent_at' => $gift->thank_you_sent_at?->format('Y-m-d'),
                'thank_you_note' => $gift->thank_you_note,
            ],
        ], 200);
    }

    /**
     * Delete a gift.
     */
    public function destroy(string $vaultId, string $contactId, int $giftId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'author_id' => Auth::id(),
            'gift_id' => $giftId,
        ];

        (new DestroyGift)->execute($data);

        return response()->json([
            'deleted' => true,
        ], 200);
    }
}
