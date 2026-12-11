<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorCategory;

class VendorCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('vendor-categories.view');
    }

    public function view(User $user, VendorCategory $category): bool
    {
        return $user->hasPermission('vendor-categories.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('vendor-categories.manage');
    }

    public function update(User $user, VendorCategory $category): bool
    {
        return $user->hasPermission('vendor-categories.manage');
    }
}
