<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorBankAccountRequest;
use App\Http\Requests\Vendor\UpdateVendorBankAccountRequest;
use App\Http\Requests\Vendor\VerifyVendorBankAccountRequest;
use App\Http\Resources\VendorBankAccountResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorBankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorBankAccountController extends Controller
{
    public function index(Vendor $vendor): AnonymousResourceCollection
    {
        Gate::authorize('viewBankAccounts', $vendor);

        return VendorBankAccountResource::collection($vendor->bankAccounts()->get());
    }

    public function store(StoreVendorBankAccountRequest $request, Vendor $vendor): JsonResponse
    {
        Gate::authorize('manageBankAccounts', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $account = DB::transaction(function () use ($vendor, $data, $actor, $request): VendorBankAccount {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->bankAccounts()->update(['is_primary' => false]);
            }

            $data['verification_status'] = VendorBankAccount::VERIFICATION_PENDING;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $account = $vendor->bankAccounts()->create($data);
            $account->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.bank_account_added',
                description: "Added bank account ({$account->bank_name}) to vendor {$vendor->code}.",
                metadata: [
                    'bank_account_id' => $account->id,
                    'bank_name' => $account->bank_name,
                    'masked_account_number' => $account->maskedAccountNumber(),
                    'is_primary' => $account->is_primary,
                ],
                request: $request
            );

            return $account;
        });

        return (new VendorBankAccountResource($account))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateVendorBankAccountRequest $request, Vendor $vendor, VendorBankAccount $bankAccount): VendorBankAccountResource
    {
        Gate::authorize('manageBankAccounts', $vendor);
        abort_if($bankAccount->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($vendor, $bankAccount, $data, $actor, $request): void {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->bankAccounts()->where('id', '!=', $bankAccount->id)->update(['is_primary' => false]);
            }

            // Re-require verification if account number or holder name changes.
            $sensitiveFieldsChanged = (isset($data['account_number']) && $data['account_number'] !== $bankAccount->account_number)
                || (isset($data['account_holder_name']) && $data['account_holder_name'] !== $bankAccount->account_holder_name);

            if ($sensitiveFieldsChanged) {
                $data['verification_status'] = VendorBankAccount::VERIFICATION_PENDING;
                $data['verified_at'] = null;
                $data['verified_by'] = null;
            }

            $data['updated_by'] = $actor->id;
            $bankAccount->update($data);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.bank_account_updated',
                description: "Updated bank account ({$bankAccount->bank_name}) for vendor {$vendor->code}.",
                metadata: [
                    'bank_account_id' => $bankAccount->id,
                    'masked_account_number' => $bankAccount->fresh()->maskedAccountNumber(),
                    'verification_reset' => $sensitiveFieldsChanged,
                ],
                request: $request
            );
        });

        return new VendorBankAccountResource($bankAccount->fresh());
    }

    public function verify(VerifyVendorBankAccountRequest $request, Vendor $vendor, VendorBankAccount $bankAccount): VendorBankAccountResource
    {
        Gate::authorize('verifyBankAccounts', $vendor);
        abort_if($bankAccount->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($vendor, $bankAccount, $data, $actor, $request): void {
            $bankAccount->update([
                'verification_status' => $data['verification_status'],
                'verified_at' => now(),
                'verified_by' => $actor->id,
                'notes' => $data['notes'] ?? $bankAccount->notes,
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.bank_account_verified',
                description: "Set bank account verification to {$data['verification_status']} for vendor {$vendor->code}.",
                metadata: [
                    'bank_account_id' => $bankAccount->id,
                    'masked_account_number' => $bankAccount->maskedAccountNumber(),
                    'verification_status' => $data['verification_status'],
                ],
                request: $request
            );
        });

        return new VendorBankAccountResource($bankAccount->fresh());
    }

    public function destroy(Request $request, Vendor $vendor, VendorBankAccount $bankAccount): JsonResponse
    {
        Gate::authorize('manageBankAccounts', $vendor);
        abort_if($bankAccount->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($vendor, $bankAccount, $actor, $request): void {
            $bankAccount->update(['is_active' => false, 'is_primary' => false, 'updated_by' => $actor->id]);
            $bankAccount->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.bank_account_removed',
                description: "Removed bank account ({$bankAccount->bank_name}) from vendor {$vendor->code}.",
                metadata: [
                    'bank_account_id' => $bankAccount->id,
                    'masked_account_number' => $bankAccount->maskedAccountNumber(),
                ],
                request: $request
            );
        });

        return response()->json(['message' => 'Vendor bank account removed successfully.']);
    }
}
