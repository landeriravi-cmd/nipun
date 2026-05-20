<?php

namespace Modules\Academic\Models;

use App\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    use TenantTrait;
    protected $fillable = ['institute_id', 'branch_id', 'user_id', 'date', 'start_time', 'end_time', 'attendance', 'type'];
}
