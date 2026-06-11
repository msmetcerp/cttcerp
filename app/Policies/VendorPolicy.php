<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\SkillGapSetupPolicy;
use Illuminate\Auth\Access\HandlesAuthorization;

class VendorPolicy
{
    use HandlesAuthorization;
    use SkillGapSetupPolicy;
}
