<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequestRequest;
use App\Http\Requests\UpdatePaymentRequestRequest;
use App\Models\PaymentRequest;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentRequestController extends Controller
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService
    ) {}

    /**
     * List all payment requests with optional status filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PaymentRequest::with(['user:id,name,email,country,currency', 'approver:id,name,email']);

        // Filter by status if provided
        if ($request->has('status') && in_array($request->status, ['pending', 'approved', 'rejected', 'expired'])) {
            $query->status($request->status);
        }

        // If user is not finance, only show their own requests
        if (!$request->user()->isFinance()) {
            $query->where('user_id', $request->user()->id);
        }

        $paymentRequests = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json($paymentRequests);
    }

    /**
     * Create a new payment request.
     */
    public function store(StorePaymentRequestRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // Use the currency from the request, or default to user's currency
        $currency = $validated['currency'] ?? $user->currency;

        try {
            $conversion = $this->exchangeRateService->convertToEur(
                (float) $validated['amount'],
                $currency
            );
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch exchange rate.',
                'error' => $e->getMessage(),
            ], 503);
        }

        $paymentRequest = PaymentRequest::create([
            'user_id' => $user->id,
            'amount' => $validated['amount'],
            'currency' => strtoupper($currency),
            'exchange_rate' => $conversion['rate'],
            'exchange_rate_source' => $conversion['source'],
            'exchange_rate_timestamp' => $conversion['timestamp'],
            'amount_in_eur' => $conversion['amount_in_eur'],
            'status' => 'pending',
            'description' => $validated['description'] ?? null,
        ]);

        $paymentRequest->load(['user:id,name,email,country,currency']);

        return response()->json([
            'message' => 'Payment request created successfully.',
            'payment_request' => $paymentRequest,
        ], 201);
    }

    /**
     * Display a specific payment request.
     */
    public function show(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $user = $request->user();

        // Only allow owner or finance to view
        if (!$user->isFinance() && $paymentRequest->user_id !== $user->id) {
            return response()->json([
                'message' => 'Unauthorized. You can only view your own payment requests.',
            ], 403);
        }

        $paymentRequest->load(['user:id,name,email,country,currency', 'approver:id,name,email']);

        return response()->json([
            'payment_request' => $paymentRequest,
        ]);
    }

    /**
     * Approve or reject a pending payment request (finance role only).
     */
    public function update(UpdatePaymentRequestRequest $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $user = $request->user();

        // Only finance role can approve/reject
        if (!$user->isFinance()) {
            return response()->json([
                'message' => 'Unauthorized. Only finance team members can approve or reject payment requests.',
            ], 403);
        }

        // Only pending requests can be updated
        if ($paymentRequest->status !== 'pending') {
            return response()->json([
                'message' => "Cannot update a payment request with status '{$paymentRequest->status}'. Only pending requests can be approved or rejected.",
            ], 422);
        }

        $validated = $request->validated();

        $paymentRequest->update([
            'status' => $validated['status'],
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        $paymentRequest->load(['user:id,name,email,country,currency', 'approver:id,name,email']);

        return response()->json([
            'message' => "Payment request {$validated['status']} successfully.",
            'payment_request' => $paymentRequest,
        ]);
    }
}
