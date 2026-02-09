<?php

declare(strict_types=1);

namespace App\Domains\Contact\ManageGifts\Web\ViewHelpers;

use App\Helpers\DateHelper;
use App\Helpers\MonetaryNumberHelper;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use App\Models\User;

class ModuleGiftViewHelper
{
    /**
     * Get data for the gift index page.
     *
     * @param Contact $contact The contact whose gifts to display
     * @param User $user The authenticated user (for locale formatting)
     * @param string|null $cursor Pagination cursor (optional)
     * @param int $perPage Items per page (default: 15, max: 100)
     * @param int|null $occasionFilter Filter by occasion ID (optional)
     * @return array Complete data array for frontend
     */
    public static function data(Contact $contact, User $user, ?string $cursor = null, int $perPage = 15, ?int $occasionFilter = null): array
    {
        $query = $contact->gifts()
            ->with([
                'givenBy',
                'givenTo',
                'lifeEvent',
                'giftOccasion',
                'giftState',
                'currency',
            ]);

        // Apply occasion filter if provided
        if ($occasionFilter !== null) {
            $query->where('gift_occasion_id', $occasionFilter);
        }

        $gifts = $query->orderByDesc('created_at')
            ->cursorPaginate($perPage, ['*'], 'cursor', $cursor);

        return [
            'gifts' => collect($gifts->items())->map(fn (Gift $gift) => self::dtoGift($gift, $contact, $user)),
            'pagination' => [
                'next_cursor' => $gifts->nextCursor()?->encode(),
                'previous_cursor' => $gifts->previousCursor()?->encode(),
                'has_more' => $gifts->hasMorePages(),
                'per_page' => $perPage,
            ],
            'occasions' => self::getOccasions($contact, $user),
            'states' => self::getStates($contact, $user),
            'contacts' => self::getVaultContacts($contact),
            'life_events' => self::getLifeEvents($contact, $user),
            'url' => [
                'index' => route('contact.gift.index', [
                    $contact->vault_id,
                    $contact->id,
                ]),
                'store' => route('contact.gift.store', [
                    $contact->vault_id,
                    $contact->id,
                ]),
                'contact' => route('contact.show', [
                    $contact->vault_id,
                    $contact->id,
                ]),
            ],
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->name,
            ],
        ];
    }

    /**
     * Transform gift to DTO.
     *
     * @param Gift $gift The gift to transform
     * @param Contact $contact The contact context
     * @param User $user The authenticated user (for locale formatting)
     * @return array Gift DTO
     */
    public static function dtoGift(Gift $gift, Contact $contact, User $user): array
    {
        return [
            'id' => $gift->id,
            'name' => $gift->name,
            'description' => $gift->description,
            'type' => $gift->type,
            'amount' => $gift->estimated_price,
            'amount_formatted' => $gift->estimated_price !== null && $gift->currency
                ? MonetaryNumberHelper::format($user, $gift->estimated_price, $gift->currency->code)
                : null,
            'currency' => $gift->currency ? [
                'id' => $gift->currency->id,
                'code' => $gift->currency->code,
            ] : null,
            'url' => $gift->url,
            'is_an_idea' => $gift->is_an_idea,
            'received_at' => $gift->received_at
                ? DateHelper::format($gift->received_at, $user)
                : null,
            'received_at_raw' => $gift->received_at?->format('Y-m-d'),
            'given_at' => $gift->given_at
                ? DateHelper::format($gift->given_at, $user)
                : null,
            'given_at_raw' => $gift->given_at?->format('Y-m-d'),
            'bought_at' => $gift->bought_at
                ? DateHelper::format($gift->bought_at, $user)
                : null,
            'bought_at_raw' => $gift->bought_at?->format('Y-m-d'),
            'thank_you_sent' => $gift->thank_you_sent,
            'thank_you_sent_at' => $gift->thank_you_sent_at
                ? DateHelper::format($gift->thank_you_sent_at, $user)
                : null,
            'thank_you_note' => $gift->thank_you_note,
            'photo_url' => $gift->photo_url,
            'life_event_id' => $gift->life_event_id,
            'giver' => $gift->givenBy ? [
                'id' => $gift->givenBy->id,
                'name' => $gift->givenBy->name,
                'avatar' => $gift->givenBy->avatar,
            ] : null,
            'recipient' => $gift->givenTo ? [
                'id' => $gift->givenTo->id,
                'name' => $gift->givenTo->name,
                'avatar' => $gift->givenTo->avatar,
            ] : null,
            'life_event' => $gift->lifeEvent ? [
                'id' => $gift->lifeEvent->id,
                'label' => $gift->lifeEvent->summary,
                'happened_at' => DateHelper::format($gift->lifeEvent->happened_at, $user),
            ] : null,
            'occasion' => $gift->giftOccasion ? [
                'id' => $gift->giftOccasion->id,
                'label' => $gift->giftOccasion->label,
            ] : null,
            'state' => $gift->giftState ? [
                'id' => $gift->giftState->id,
                'label' => $gift->giftState->label,
            ] : null,
            'created_at' => DateHelper::format($gift->created_at, $user),
            'updated_at' => DateHelper::format($gift->updated_at, $user),
            'actions' => [
                'update' => route('contact.gift.update', [
                    $gift->contact->vault_id,
                    $gift->contact_id,
                    $gift->id,
                ]),
                'destroy' => route('contact.gift.destroy', [
                    $gift->contact->vault_id,
                    $gift->contact_id,
                    $gift->id,
                ]),
                'thank_you' => route('contact.gift.thank-you', [
                    $gift->contact->vault_id,
                    $gift->contact_id,
                    $gift->id,
                ]),
            ],
        ];
    }

    /**
     * Get available gift occasions for the account.
     *
     * Returns all gift occasions configured for the account, ordered by position.
     * Each occasion includes an id and localized label.
     *
     * @param Contact $contact The contact whose account to query
     * @param User $user The authenticated user (for future locale support)
     * @return array<int, array{id: int, label: string}> Array of occasion DTOs
     */
    private static function getOccasions(Contact $contact, User $user): array
    {
        return GiftOccasion::where('account_id', $contact->vault->account_id)
            ->orderBy('position')
            ->get()
            ->map(fn (GiftOccasion $occasion) => [
                'id' => $occasion->id,
                'label' => $occasion->label,
            ])
            ->toArray();
    }

    /**
     * Get available gift states for the account.
     *
     * Returns all gift states configured for the account, ordered by position.
     * Each state includes an id and localized label.
     *
     * @param Contact $contact The contact whose account to query
     * @param User $user The authenticated user (for future locale support)
     * @return array<int, array{id: int, label: string}> Array of state DTOs
     */
    private static function getStates(Contact $contact, User $user): array
    {
        return GiftState::where('account_id', $contact->vault->account_id)
            ->orderBy('position')
            ->get()
            ->map(fn (GiftState $state) => [
                'id' => $state->id,
                'label' => $state->label,
            ])
            ->toArray();
    }

    /**
     * Get contacts in vault for giver/recipient selection.
     *
     * Returns all contacts in the same vault, excluding the current contact.
     * Contacts are ordered by last name, then first name.
     *
     * @param Contact $contact The contact whose vault to query
     * @return array<int, array{id: int, name: string, avatar: ?string}> Array of contact DTOs
     */
    private static function getVaultContacts(Contact $contact): array
    {
        return $contact->vault->contacts()
            ->where('id', '!=', $contact->id)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'avatar' => $c->avatar,
            ])
            ->toArray();
    }

    /**
     * Get life events for the contact for gift linking.
     *
     * Returns all life events associated with the contact.
     * Events are ordered by date descending (most recent first).
     *
     * @param Contact $contact The contact whose life events to query
     * @param User $user The authenticated user (for date formatting)
     * @return array<int, array{id: int, label: string}> Array of life event DTOs
     */
    private static function getLifeEvents(Contact $contact, User $user): array
    {
        return $contact->lifeEvents()
            ->orderByDesc('happened_at')
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'label' => $event->summary . ' (' . DateHelper::format($event->happened_at, $user) . ')',
            ])
            ->toArray();
    }
}
