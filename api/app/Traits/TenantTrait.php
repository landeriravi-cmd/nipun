<?php

namespace App\Traits;

use App\Services\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait TenantTrait
{
    /**
     * Boot the TenantTrait to add global monitoring of the institute_id.
     */
    protected static function bootTenantTrait(): void
    {
        // Automatically add the institute_id filter to every query
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (TenantManager::getTenantId()) {
                $builder->where('institute_id', TenantManager::getTenantId());
            }
        });

        // Automatically set the institute_id when a new record is created
        static::creating(function (Model $model) {
            if (!$model->institute_id && TenantManager::getTenantId()) {
                $model->institute_id = TenantManager::getTenantId();
            }
        });
    }

    /**
     * Helper to get the related institute.
     */
    public function institute()
    {
        return $this->belongsTo('Modules\Authentication\Models\Institute', 'institute_id');
    }
}
