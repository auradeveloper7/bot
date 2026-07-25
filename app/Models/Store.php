<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'owner_user_id',
        'name',
        'slug',
        'description',
        'customer_notice',
        'logo_path',
        'banner_path',
        'primary_color',
        'default_language',
        'default_currency',
        'price_display_unit',
        'timezone',
        'contact_username',
        'support_phone',
        'support_email',
        'address',
        'contact_instagram',
        'payment_preferences',
        'card_to_card_number',
        'card_to_card_holder_name',
        'card_to_card_instructions',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'payment_preferences' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(StoreMembership::class);
    }

    public function telegramBot(): HasOne
    {
        return $this->hasOne(TelegramBot::class);
    }

    public function telegramMiniAppSessions(): HasMany
    {
        return $this->hasMany(TelegramMiniAppSession::class);
    }

    public function templateAssignment(): HasOne
    {
        return $this->hasOne(StoreTemplateAssignment::class);
    }

    public function storeFeatures(): HasMany
    {
        return $this->hasMany(StoreFeature::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(StoreEntitlement::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(StoreSubscription::class);
    }

    public function trials(): HasMany
    {
        return $this->hasMany(StoreTrial::class);
    }

    public function productCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function shippingProfile(): HasOne
    {
        return $this->hasOne(ShippingProfile::class);
    }

    public function referralProgram(): HasOne
    {
        return $this->hasOne(ReferralProgram::class);
    }

    public function referralCodes(): HasMany
    {
        return $this->hasMany(ReferralCode::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    public function referralRewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class);
    }

    public function customerRewards(): HasMany
    {
        return $this->hasMany(CustomerReward::class);
    }
}
