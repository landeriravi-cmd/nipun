<?php

namespace Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\TenantTrait;

class AcademicYear extends Model
{
    use TenantTrait;

    protected $table = 'academic_years';

    protected $fillable = ['institute_id', 'session', 'year'];
}
