<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;

class ProductCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('product-categories.view');
    }

    public function view(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('product-categories.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('product-categories.manage');
    }

    public function update(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('product-categories.manage');
    }
}
