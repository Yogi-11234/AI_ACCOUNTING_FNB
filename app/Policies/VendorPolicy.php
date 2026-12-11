<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('vendors.view');
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('vendors.create');
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.update');
    }

    public function manageStatus(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.status.manage');
    }

    public function assignPaymentTerm(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.payment-terms.assign');
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.delete');
    }

    public function viewBankAccounts(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.bank.view');
    }

    public function manageBankAccounts(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.bank.manage');
    }

    public function verifyBankAccounts(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.bank.verify');
    }

    public function viewTaxProfile(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.tax.view');
    }

    public function manageTaxProfile(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.tax.manage');
    }

    public function viewDocuments(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.documents.view');
    }

    public function manageDocuments(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.documents.manage');
    }

    public function viewAuditLogs(User $user, Vendor $vendor): bool
    {
        return $user->hasPermission('vendors.audit.view')
            || $user->hasPermission('audit-logs.view');
    }
}
