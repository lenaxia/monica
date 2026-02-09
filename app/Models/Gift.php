<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gift extends Model
{
    use HasFactory;

    protected $table = 'gifts';

    /**
     * Possible gift types.
     */
    public const TYPE_RECEIVED = 'received';

    public const TYPE_GIVEN = 'given';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'giver_contact_id',
        'recipient_contact_id',
        'life_event_id',
        'gift_occasion_id',
        'gift_state_id',
        'currency_id',
        'type',
        'name',
        'description',
        'estimated_price',
        'url',
        'photo_url',
        'is_an_idea',
        'thank_you_sent',
        'thank_you_sent_at',
        'thank_you_note',
        'received_at',
        'given_at',
        'bought_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'thank_you_sent' => 'boolean',
        'is_an_idea' => 'boolean',
        'received_at' => 'datetime',
        'given_at' => 'datetime',
        'bought_at' => 'datetime',
        'thank_you_sent_at' => 'date',
        'estimated_price' => 'integer',
    ];

    /**
     * Get the contact this gift belongs to (owner of the gift record).
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the contact who gave this gift.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Contact, $this>
     */
    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'giver_contact_id');
    }

    /**
     * Get the contact who received this gift.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Contact, $this>
     */
    public function givenTo(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'recipient_contact_id');
    }

    /**
     * Get the life event associated with this gift.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\LifeEvent, $this>
     */
    public function lifeEvent(): BelongsTo
    {
        return $this->belongsTo(LifeEvent::class);
    }

    /**
     * Get the gift occasion.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\GiftOccasion, $this>
     */
    public function giftOccasion(): BelongsTo
    {
        return $this->belongsTo(GiftOccasion::class);
    }

    /**
     * Get the gift state.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\GiftState, $this>
     */
    public function giftState(): BelongsTo
    {
        return $this->belongsTo(GiftState::class);
    }

    /**
     * Get the currency.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Scope a query to only include received gifts.
     */
    public function scopeReceived($query)
    {
        return $query->where('type', self::TYPE_RECEIVED);
    }

    /**
     * Scope a query to only include given gifts.
     */
    public function scopeGiven($query)
    {
        return $query->where('type', self::TYPE_GIVEN);
    }

    /**
     * Scope a query to only include gifts with pending thank you notes.
     */
    public function scopePendingThankYou($query)
    {
        return $query->where('type', self::TYPE_RECEIVED)
                     ->where('thank_you_sent', false);
    }

    /**
     * Get formatted price.
     */
    public function getFormattedPriceAttribute(): ?string
    {
        if ($this->estimated_price === null) {
            return null;
        }

        $amount = $this->estimated_price / 100;
        $symbol = $this->currency?->symbol ?? '$';

        return $symbol.number_format($amount, 2);
    }
}
