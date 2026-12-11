<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StorePaymentTermRequest;
use App\Http\Requests\Vendor\UpdatePaymentTermRequest;
use App\Http\Resources\PaymentTermResource;
use App\Models\PaymentTerm;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentTermController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PaymentTerm::class);

        $query = PaymentTerm::query()->orderBy('due_days')->orderBy('code');

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        return PaymentTermResource::collection($query->get());
    }

    public function store(StorePaymentTermRequest $request): JsonResponse
    {
        Gate::authorize('create', PaymentTerm::class);

        /** @var User $actor */
        $actor = $request->user();

        $term = DB::transaction(function () use ($request, $actor): PaymentTerm {
            $term = PaymentTerm::create($request->validated());
            $term->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'payment_term',
                subjectId: $term->id,
                action: 'payment_term.created',
                description: "Created payment term {$term->code}.",
                metadata: $request->validated(),
                request: $request
            );

            return $term;
        });

        return (new PaymentTermResource($term))
            ->response()
            ->setStatusCode(201);
    }

    public function show(PaymentTerm $paymentTerm): PaymentTermResource
    {
        Gate::authorize('view', $paymentTerm);

        return new PaymentTermResource($paymentTerm);
    }

    public function update(UpdatePaymentTermRequest $request, PaymentTerm $paymentTerm): PaymentTermResource
    {
        Gate::authorize('update', $paymentTerm);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $paymentTerm, $actor): void {
            $before = $paymentTerm->only(['code', 'name', 'due_days', 'is_active']);
            $paymentTerm->update($request->validated());
            $after = $paymentTerm->fresh()->only(['code', 'name', 'due_days', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'payment_term',
                subjectId: $paymentTerm->id,
                action: 'payment_term.updated',
                description: "Updated payment term {$paymentTerm->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new PaymentTermResource($paymentTerm->fresh());
    }
}
