<?php

namespace App\Policies;

use App\Models\PaymentTerm;
use App\Models\User;

class PaymentTermPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('payment-terms.view');
    }

    public function view(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->hasPermission('payment-terms.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('payment-terms.manage');
    }

    public function update(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->hasPermission('payment-terms.manage');
    }
}
