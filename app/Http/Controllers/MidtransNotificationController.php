<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Http\Requests\MidtransNotificationRequest;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): void
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Receive and process Midtrans HTTP payment notification webhooks.
     */
    public function store(MidtransNotificationRequest $request, PaymentService $paymentService): JsonResponse
    {
        try {
            $bill = $paymentService->handleNotification($request->validated());
        } catch (MidtransException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        } catch (ModelNotFoundException) {
            return response()->json([
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'ok',
            'order_id' => $bill->midtrans_order_id,
            'bill_status' => $bill->status->value,
            'invoice_status' => $bill->invoice->status->value,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): void
    {
        //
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
