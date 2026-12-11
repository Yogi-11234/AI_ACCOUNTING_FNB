<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\AssignVendorPaymentTermRequest;
use App\Http\Requests\Vendor\StoreVendorRequest;
use App\Http\Requests\Vendor\UpdateVendorRequest;
use App\Http\Requests\Vendor\UpdateVendorStatusRequest;
use App\Http\Resources\UserActivityLogResource;
use App\Http\Resources\VendorResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Vendor::class);

        $query = Vendor::query()
            ->with(['paymentTerm', 'categories'])
            ->orderBy('code');

        if ($request->boolean('active_only')) {
            $query->active();
        } elseif ($request->filled('status')) {
            $status = (string) $request->query('status');
            if (in_array($status, Vendor::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('vendor_type')) {
            $vendorType = (string) $request->query('vendor_type');
            if (in_array($vendorType, Vendor::TYPES, true)) {
                $query->where('vendor_type', $vendorType);
            }
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->query('category_id');
            $query->whereHas('categories', fn (Builder $q) => $q->where('vendor_categories.id', $categoryId));
        }

        if ($request->filled('payment_term_id')) {
            $query->where('payment_term_id', (int) $request->query('payment_term_id'));
        }

        if ($request->filled('search')) {
            $likeTerm = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(code) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(COALESCE(legal_name, \'\')) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return VendorResource::collection($query->paginate($perPage));
    }

    public function store(StoreVendorRequest $request): JsonResponse
    {
        Gate::authorize('create', Vendor::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        if (! empty($data['payment_term_id']) && ! $actor->hasPermission('vendors.payment-terms.assign')) {
            abort(403, 'You are not authorized to assign vendor payment terms.');
        }

        $categoryIds = array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])));
        $primaryCategoryId = isset($data['primary_category_id'])
            ? (int) $data['primary_category_id']
            : ($categoryIds[0] ?? null);
        unset($data['category_ids'], $data['primary_category_id']);

        $vendor = DB::transaction(function () use ($data, $categoryIds, $primaryCategoryId, $actor, $request): Vendor {
            $data['code'] = $data['code'] ?? Vendor::generateNextCode();
            $data['status'] = Vendor::STATUS_ACTIVE;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $vendor = Vendor::create($data);
            $vendor->refresh();

            if (! empty($categoryIds)) {
                $syncData = [];
                foreach ($categoryIds as $catId) {
                    $syncData[$catId] = ['is_primary' => $catId === $primaryCategoryId];
                }
                $vendor->categories()->sync($syncData);
            }

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.created',
                description: "Created vendor {$vendor->code} ({$vendor->name}).",
                metadata: [
                    'code' => $vendor->code,
                    'name' => $vendor->name,
                    'vendor_type' => $vendor->vendor_type,
                    'category_ids' => $categoryIds,
                    'payment_term_id' => $vendor->payment_term_id,
                ],
                request: $request
            );

            return $vendor;
        });

        $vendor->load(['paymentTerm', 'categories']);

        return (new VendorResource($vendor))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Vendor $vendor): VendorResource
    {
        Gate::authorize('view', $vendor);

        $vendor->load([
            'paymentTerm',
            'categories',
            'contacts',
            'addresses',
            'taxProfile',
            'documents',
        ]);

        return new VendorResource($vendor);
    }

    public function update(UpdateVendorRequest $request, Vendor $vendor): VendorResource
    {
        Gate::authorize('update', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $hasCategories = array_key_exists('category_ids', $data);
        $categoryIds = array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])));
        $primaryCategoryId = isset($data['primary_category_id'])
            ? (int) $data['primary_category_id']
            : ($categoryIds[0] ?? null);
        unset($data['category_ids'], $data['primary_category_id']);

        DB::transaction(function () use ($vendor, $data, $hasCategories, $categoryIds, $primaryCategoryId, $actor, $request): void {
            $before = $vendor->only(['code', 'name', 'legal_name', 'vendor_type', 'email', 'phone']);
            $beforeCategories = $vendor->categories()->pluck('vendor_categories.id')->all();

            $data['updated_by'] = $actor->id;
            $vendor->update($data);

            if ($hasCategories) {
                $syncData = [];
                foreach ($categoryIds as $catId) {
                    $syncData[$catId] = ['is_primary' => $catId === $primaryCategoryId];
                }
                $vendor->categories()->sync($syncData);
            }

            $after = $vendor->fresh()->only(['code', 'name', 'legal_name', 'vendor_type', 'email', 'phone']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: $hasCategories ? 'vendor.updated_with_categories' : 'vendor.updated',
                description: "Updated vendor {$vendor->code}.",
                metadata: [
                    'before' => $before,
                    'after' => $after,
                    'before_category_ids' => $beforeCategories,
                    'after_category_ids' => $hasCategories ? $categoryIds : $beforeCategories,
                ],
                request: $request
            );
        });

        return new VendorResource($vendor->fresh(['paymentTerm', 'categories']));
    }

    public function updateStatus(UpdateVendorStatusRequest $request, Vendor $vendor): VendorResource
    {
        Gate::authorize('manageStatus', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($vendor, $data, $actor, $request): void {
            $beforeStatus = $vendor->status;

            $vendor->update([
                'status' => $data['status'],
                'status_reason' => $data['reason'] ?? null,
                'status_changed_at' => now(),
                'status_changed_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.status_changed',
                description: "Changed vendor {$vendor->code} status from {$beforeStatus} to {$data['status']}.",
                metadata: [
                    'before_status' => $beforeStatus,
                    'after_status' => $data['status'],
                    'reason' => $data['reason'] ?? null,
                ],
                request: $request
            );
        });

        return new VendorResource($vendor->fresh(['paymentTerm', 'categories']));
    }

    public function assignPaymentTerm(AssignVendorPaymentTermRequest $request, Vendor $vendor): VendorResource
    {
        Gate::authorize('assignPaymentTerm', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $newTermId = $request->validated('payment_term_id');

        DB::transaction(function () use ($vendor, $newTermId, $actor, $request): void {
            $beforeTermId = $vendor->payment_term_id;

            $vendor->update([
                'payment_term_id' => $newTermId,
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.payment_term_assigned',
                description: "Updated payment term for vendor {$vendor->code}.",
                metadata: [
                    'before_payment_term_id' => $beforeTermId,
                    'after_payment_term_id' => $newTermId,
                ],
                request: $request
            );
        });

        return new VendorResource($vendor->fresh(['paymentTerm', 'categories']));
    }

    /**
     * Soft-delete (archive) a vendor while preserving historical references.
     */
    public function destroy(Request $request, Vendor $vendor): JsonResponse
    {
        Gate::authorize('delete', $vendor);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($vendor, $actor, $request): void {
            $vendor->update([
                'status' => Vendor::STATUS_INACTIVE,
                'status_reason' => 'Archived via soft delete',
                'status_changed_at' => now(),
                'status_changed_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $vendor->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.archived',
                description: "Archived vendor {$vendor->code}.",
                request: $request
            );
        });

        return response()->json([
            'message' => 'Vendor archived successfully.',
        ]);
    }

    public function auditLogs(Request $request, Vendor $vendor): AnonymousResourceCollection
    {
        Gate::authorize('viewAuditLogs', $vendor);

        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $logs = UserActivityLog::query()
            ->with('actor')
            ->where('subject_type', 'vendor')
            ->where('subject_id', $vendor->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return UserActivityLogResource::collection($logs);
    }
}
