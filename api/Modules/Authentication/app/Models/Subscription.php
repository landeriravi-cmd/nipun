<?php

namespace Modules\Authentication\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['institute_id', 'plan_id', 'start_date', 'end_date', 'status', 'invoice_details'];

    protected $casts = [
        'invoice_details' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->select(['id', 'name']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public const GRACE_PERIOD_DAYS = 5;

    public function isActive(): bool
    {
        // Active if status is 'active' AND within (end_date + grace_period)
        $expiryWithGrace = $this->end_date->copy()->addDays(self::GRACE_PERIOD_DAYS);
        return $this->status === 'active' && now()->lte($expiryWithGrace);
    }

    public function isWithinGracePeriod(): bool
    {
        return $this->status === 'active' && now()->gt($this->end_date) && now()->lte($this->end_date->copy()->addDays(self::GRACE_PERIOD_DAYS));
    }
}
