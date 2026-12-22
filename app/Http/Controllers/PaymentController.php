<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Http\Requests\StorePaymentRequest;
use App\Models\User;
use App\Services\PaymentAccessService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Display the checkout & payment page.
     */
    public function index(Request $request, PaymentAccessService $paymentAccessService): View
    {
        $authenticatedUser = $request->user();

        return view(
            'visitor.payment',
            $paymentAccessService->getPaymentViewData($authenticatedUser instanceof User ? $authenticatedUser : null),
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Create an invoice, bill, and Midtrans Snap transaction for the authenticated customer.
     */
    public function store(StorePaymentRequest $request, PaymentService $paymentService): JsonResponse
    {
        /** @var User $customerUser */
        $customerUser = $request->user();

        try {
            $checkoutResult = $paymentService->createCheckoutTransaction($customerUser, $request->validated());
        } catch (MidtransException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        }

        return response()->json([
            'data' => $checkoutResult,
        ], 201);
    }

    /**
     * Display and reconcile the latest payment status for the customer's Midtrans order ID.
     */
    public function show(
        Request $request,
        string $id,
        PaymentAccessService $paymentAccessService,
        PaymentService $paymentService,
    ): JsonResponse {
        $authenticatedUser = $request->user();

        if (! $paymentAccessService->canAccess($authenticatedUser instanceof User ? $authenticatedUser : null)) {
            return response()->json([
                'message' => 'Akses ditolak. Silakan login sebagai customer terverifikasi.',
            ], 403);
        }

        /** @var User $customerUser */
        $customerUser = $authenticatedUser;

        try {
            $statusData = $paymentService->syncOrderStatusForCustomer($customerUser, $id);
        } catch (ModelNotFoundException) {
            return response()->json([
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $statusData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): void
    {
        //
    }
}
