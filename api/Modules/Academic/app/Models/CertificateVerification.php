<?php

namespace Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\TenantTrait;

class CertificateVerification extends Model
{
    use TenantTrait;

    protected $fillable = [
        'institute_id',
        'student_id',
        'certificate_type',
        'certificate_number',
        'blockchain_hash',
        'metadata',
        'is_valid',
    ];

    protected $casts = [
        'metadata' => 'json',
        'is_valid' => 'boolean',
    ];
}
