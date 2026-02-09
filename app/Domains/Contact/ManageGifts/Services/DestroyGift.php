<?php

declare(strict_types=1);

namespace App\Domains\Contact\ManageGifts\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Contact;
use App\Models\Gift;
use App\Services\BaseService;

class DestroyGift extends BaseService implements ServiceInterface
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
     * Delete a gift.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): bool
    {
        $this->validateRules($data);
        $this->gift = Gift::findOrFail($data['gift_id']);
        $this->validateGiftBelongsToVault($data);
        $contact = $this->gift->contact;
        $this->gift->delete();
        $contact->touch();

        return true;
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
}
