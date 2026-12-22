<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PaymentAccessService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MakePaymentController extends Controller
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
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the dedicated Midtrans Snap make-payment page for an existing customer invoice.
     */
    public function show(
        Request $request,
        string $noForm,
        PaymentAccessService $paymentAccessService,
        PaymentService $paymentService,
    ): View|RedirectResponse {
        $authenticatedUser = $request->user();

        if (! $authenticatedUser instanceof User) {
            return redirect()->to($paymentAccessService->buildPortalLoginUrl());
        }

        if (! $paymentAccessService->canAccess($authenticatedUser)) {
            abort(403, 'Akses ditolak. Halaman pembayaran hanya dapat diakses oleh customer terverifikasi.');
        }

        try {
            $viewData = $paymentService->getMakePaymentViewData($authenticatedUser, $noForm);
        } catch (ModelNotFoundException) {
            abort(404);
        }

        return view('visitor.make-payment', $viewData);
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
