<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\LabData;
use App\Models\User;

class LabDataPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teknisi, Role::TeknisiOperasional, Role::PengawasKawasan, Role::PelakuUsaha], true);
    }

    public function view(User $user, LabData $labData): bool
    {
        return in_array($user->role, [Role::Teknisi, Role::TeknisiOperasional, Role::PengawasKawasan], true)
            || $user->id === $labData->business->owner_id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Teknisi, Role::TeknisiOperasional], true);
    }
}
