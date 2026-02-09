<?php

declare(strict_types=1);

namespace App\Domains\Contact\ManageGifts\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Contact;
use App\Models\Gift;
use App\Services\BaseService;

class UpdateGift extends BaseService implements ServiceInterface
{
    private Gift $gift;

    /**
     * Get the validation rules that apply to the service.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'gift_id' => 'required|integer|exists:gifts,id',
            'giver_contact_id' => 'nullable|uuid|exists:contacts,id',
            'recipient_contact_id' => 'nullable|uuid|exists:contacts,id',
            'life_event_id' => 'nullable|integer|exists:life_events,id',
            'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
            'gift_state_id' => 'nullable|integer|exists:gift_states,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'estimated_price' => 'nullable|integer|min:0',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'received_at' => 'nullable|date',
            'given_at' => 'nullable|date',
            'bought_at' => 'nullable|date',
            'photo_url' => 'nullable|string|max:255|url',
            'is_an_idea' => 'nullable|boolean',
            'url' => 'nullable|string|max:255|url',
        ];
    }

    /**
     * Get the permissions that apply to the user calling the service.
     *
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    /**
     * Update a gift.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Gift
    {
        $this->validateRules($data);
        $this->gift = Gift::findOrFail($data['gift_id']);
        $this->validateGiftBelongsToVault($data);
        $this->validateGiverRecipientLogic($data);
        $this->update($data);
        $this->updateContactTimestamp();

        return $this->gift;
    }

    /**
     * Validate that the gift belongs to the vault.
     *
     * @param  array<string, mixed>  $data
     */
    private function validateGiftBelongsToVault(array $data): void
    {
        $contact = Contact::where('id', $this->gift->contact_id)
            ->where('vault_id', $data['vault_id'])
            ->firstOrFail();
    }

    /**
     * Validate giver/recipient logic for updates.
     *
     * @param  array<string, mixed>  $data
     */
    private function validateGiverRecipientLogic(array $data): void
    {
        // SECURITY: Prevent type changes - this is a critical security check
        // Frontend disables the type field, but attackers could bypass client-side validation
        if (array_key_exists('type', $data) && $data['type'] !== $this->gift->type) {
            throw new \InvalidArgumentException(
                'Gift type cannot be changed after creation'
            );
        }

        // Only validate giver if it's being updated
        if (array_key_exists('giver_contact_id', $data) && ! empty($data['giver_contact_id'])) {
            $giver = Contact::findOrFail($data['giver_contact_id']);
            if ($giver->vault_id !== $data['vault_id']) {
                throw new \InvalidArgumentException(
                    'Giver must be in the same vault'
                );
            }
        }

        // Only validate recipient if it's being updated
        if (array_key_exists('recipient_contact_id', $data) && ! empty($data['recipient_contact_id'])) {
            $recipient = Contact::findOrFail($data['recipient_contact_id']);
            if ($recipient->vault_id !== $data['vault_id']) {
                throw new \InvalidArgumentException(
                    'Recipient must be in the same vault'
                );
            }
        }

        // Ensure giver and recipient are different (check both new and existing values)
        $giverContactId = array_key_exists('giver_contact_id', $data)
            ? $data['giver_contact_id']
            : $this->gift->giver_contact_id;
        
        $recipientContactId = array_key_exists('recipient_contact_id', $data)
            ? $data['recipient_contact_id']
            : $this->gift->recipient_contact_id;

        if (! empty($giverContactId) &&
            ! empty($recipientContactId) &&
            $giverContactId === $recipientContactId) {
            throw new \InvalidArgumentException(
                'Giver and recipient cannot be the same contact'
            );
        }
    }

    /**
     * Update the gift record.
     *
     * @param  array<string, mixed>  $data
     */
    private function update(array $data): void
    {
        $updateData = [];

        // Only update fields that are actually provided
        $updateData['name'] = $data['name'];

        if (array_key_exists('giver_contact_id', $data)) {
            $updateData['giver_contact_id'] = $this->valueOrNull($data, 'giver_contact_id');
        }

        if (array_key_exists('recipient_contact_id', $data)) {
            $updateData['recipient_contact_id'] = $this->valueOrNull($data, 'recipient_contact_id');
        }

        if (array_key_exists('life_event_id', $data)) {
            $updateData['life_event_id'] = $this->valueOrNull($data, 'life_event_id');
        }

        if (array_key_exists('gift_occasion_id', $data)) {
            $updateData['gift_occasion_id'] = $this->valueOrNull($data, 'gift_occasion_id');
        }

        if (array_key_exists('gift_state_id', $data)) {
            $updateData['gift_state_id'] = $this->valueOrNull($data, 'gift_state_id');
        }

        if (array_key_exists('description', $data)) {
            $updateData['description'] = $this->valueOrNull($data, 'description');
        }

        if (array_key_exists('estimated_price', $data)) {
            $updateData['estimated_price'] = $this->valueOrNull($data, 'estimated_price');
        }

        if (array_key_exists('currency_id', $data)) {
            $updateData['currency_id'] = $this->valueOrNull($data, 'currency_id');
        }

        if (array_key_exists('received_at', $data)) {
            $updateData['received_at'] = $this->valueOrNull($data, 'received_at');
        }

        if (array_key_exists('given_at', $data)) {
            $updateData['given_at'] = $this->valueOrNull($data, 'given_at');
        }

        if (array_key_exists('bought_at', $data)) {
            $updateData['bought_at'] = $this->valueOrNull($data, 'bought_at');
        }

        if (array_key_exists('photo_url', $data)) {
            $updateData['photo_url'] = $this->valueOrNull($data, 'photo_url');
        }

        if (array_key_exists('is_an_idea', $data)) {
            $updateData['is_an_idea'] = $data['is_an_idea'] ?? false;
        }

        if (array_key_exists('url', $data)) {
            $updateData['url'] = $this->valueOrNull($data, 'url');
        }

        $this->gift->update($updateData);
    }

    /**
     * Update contact's last edited timestamp.
     */
    private function updateContactTimestamp(): void
    {
        $this->gift->contact->touch();
    }
}
