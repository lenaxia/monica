<?php

namespace App\Domains\Contact\ManageGifts\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Contact;
use App\Models\Gift;
use App\Services\BaseService;

class CreateGift extends BaseService implements ServiceInterface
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
            'contact_id' => 'required|uuid|exists:contacts,id',
            'giver_contact_id' => 'nullable|uuid|exists:contacts,id',
            'recipient_contact_id' => 'nullable|uuid|exists:contacts,id',
            'life_event_id' => 'nullable|integer|exists:life_events,id',
            'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
            'gift_state_id' => 'nullable|integer|exists:gift_states,id',
            'type' => 'required|in:received,given',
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
            'contact_must_belong_to_vault',
        ];
    }

    /**
     * Create a gift.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Gift
    {
        $this->validateRules($data);
        $this->validateGiverRecipientLogic($data);
        $this->create($data);
        $this->updateContactTimestamp($data);

        return $this->gift;
    }

    /**
     * Validate giver/recipient logic based on gift type.
     *
     * Data Model Explanation:
     * - contact_id: The contact whose profile this gift is recorded on (always the URL contact)
     * - For 'received' gifts: contact_id is the recipient, giver_contact_id must be provided
     * - For 'given' gifts: contact_id is the giver, recipient_contact_id must be provided
     *
     * @param  array<string, mixed>  $data
     */
    private function validateGiverRecipientLogic(array $data): void
    {
        if ($data['type'] === 'received') {
            // For received gifts, giver should be set
            if (empty($data['giver_contact_id'])) {
                throw new \InvalidArgumentException(
                    'Given by contact is required for received gifts'
                );
            }

            // Check giver is in same vault
            $giver = Contact::findOrFail($data['giver_contact_id']);
            if ($giver->vault_id !== $data['vault_id']) {
                throw new \InvalidArgumentException(
                    'Giver must be in the same vault'
                );
            }

            // Validate giver is not the same as the contact (can't give to yourself)
            if ($data['giver_contact_id'] === $data['contact_id']) {
                throw new \InvalidArgumentException(
                    'Giver and recipient cannot be the same contact'
                );
            }
        }

        if ($data['type'] === 'given') {
            // For given gifts, recipient should be set
            if (empty($data['recipient_contact_id'])) {
                throw new \InvalidArgumentException(
                    'Given to contact is required for given gifts'
                );
            }

            // Check recipient is in same vault
            $recipient = Contact::findOrFail($data['recipient_contact_id']);
            if ($recipient->vault_id !== $data['vault_id']) {
                throw new \InvalidArgumentException(
                    'Recipient must be in the same vault'
                );
            }

            // Validate recipient is not the same as the contact (can't give to yourself)
            if ($data['recipient_contact_id'] === $data['contact_id']) {
                throw new \InvalidArgumentException(
                    'Giver and recipient cannot be the same contact'
                );
            }
        }

        // Additional safety check: ensure giver and recipient are different if both provided
        if (isset($data['giver_contact_id']) &&
            isset($data['recipient_contact_id']) &&
            $data['giver_contact_id'] === $data['recipient_contact_id']) {
            throw new \InvalidArgumentException(
                'Giver and recipient cannot be the same contact'
            );
        }
    }

    /**
     * Create the gift record.
     *
     * @param  array<string, mixed>  $data
     */
    private function create(array $data): void
    {
        $this->gift = Gift::create([
            'contact_id' => $data['contact_id'],
            'giver_contact_id' => $this->valueOrNull($data, 'giver_contact_id'),
            'recipient_contact_id' => $data['type'] === 'received'
                ? $data['contact_id']
                : $this->valueOrNull($data, 'recipient_contact_id'),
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
            'bought_at' => $this->valueOrNull($data, 'bought_at'),
            'photo_url' => $this->valueOrNull($data, 'photo_url'),
            'is_an_idea' => $data['is_an_idea'] ?? false,
            'url' => $this->valueOrNull($data, 'url'),
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
            'thank_you_note' => null,
        ]);
    }

    /**
     * Update contact's last edited timestamp.
     */
    private function updateContactTimestamp(array $data): void
    {
        $contact = Contact::findOrFail($data['contact_id']);
        $contact->touch();
    }
}
