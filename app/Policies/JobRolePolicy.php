<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\SkillGapSetupPolicy;
use Illuminate\Auth\Access\HandlesAuthorization;

class JobRolePolicy
{
    use HandlesAuthorization;
    use SkillGapSetupPolicy;
}
