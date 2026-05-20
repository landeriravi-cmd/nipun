<?php

namespace App\Enums;

/**
 * @deprecated Use Spatie roles by name (see config/saas.php) or Permission models.
 *             Kept only for any legacy references; new code must not depend on numeric ids.
 */
enum RoleEnum: int
{
    case SUPERADMIN = 1;
    case ADMIN = 2;
    case MANAGER = 3;
    case EMPLOYEE = 4;
}
