<?php

declare(strict_types=1);

namespace App\Domains\Contact\ManageGifts\Services;

use App\Exceptions\NotEnoughPermissionException;
use App\Interfaces\ServiceInterface;
use App\Models\Contact;
use App\Models\Gift;
use App\Services\BaseService;
use Carbon\Carbon;

class ToggleThankYouSent extends BaseService implements ServiceInterface
{
    private Gift $gift;

    /**
     * Get the validation rules that apply to the service.
     */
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

    /**
     * Get the permissions that apply to the user calling the service.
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
     * Toggle the thank you sent status of a gift.
     */
    public function execute(array $data): Gift
    {
        $this->validateRules($data);
        
        $this->gift = Gift::findOrFail($data['gift_id']);
        
        $this->validateGiftBelongsToVault($data);
        $this->validateGiftType();
        $this->toggle($data);
        
        $this->gift->contact->touch();

        return $this->gift;
    }

    /**
     * Validate that the gift belongs to the specified vault.
     */
    private function validateGiftBelongsToVault(array $data): void
    {
        $exists = Contact::where('id', $this->gift->contact_id)
            ->where('vault_id', $data['vault_id'])
            ->exists();
        
        if (! $exists) {
            throw new NotEnoughPermissionException(
                'The gift does not belong to this vault'
            );
        }
    }

    /**
     * Validate that the gift type is 'received'.
     */
    private function validateGiftType(): void
    {
        if ($this->gift->type !== 'received') {
            throw new \InvalidArgumentException(
                'Thank you notes only apply to received gifts'
            );
        }
    }

    /**
     * Toggle the thank you sent status.
     */
    private function toggle(array $data): void
    {
        $newStatus = ! $this->gift->thank_you_sent;

        $this->gift->update([
            'thank_you_sent' => $newStatus,
            'thank_you_sent_at' => $newStatus ? Carbon::now()->toDateString() : null,
            'thank_you_note' => $this->valueOrNull($data, 'thank_you_note'),
        ]);
    }
}
