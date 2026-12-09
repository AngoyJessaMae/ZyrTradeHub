<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitPaymentProofRequest;
use App\Models\Payment;
use App\Services\ManualPaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly ManualPaymentService $payments) {}

    public function show(Request $request, Payment $payment)
    {
        $payment->load('vendorOrder.order.customer.user', 'vendorOrder.vendor', 'vendorPaymentMethod', 'submissions');
        $this->authorize('view', $payment);
        return view('payments.show', compact('payment'));
    }

    public function submit(SubmitPaymentProofRequest $request, Payment $payment)
    {
        $submission = $this->payments->submitProof($request->user(), $payment->load('vendorOrder.order.customer.user', 'vendorOrder.payment'), $request->file('proof'), $request->validated('reference_number'));
        return response()->json(['message' => 'Payment proof submitted for vendor verification.', 'submission_id' => $submission->id], 201);
    }

    public function proof(Request $request, Payment $payment, string $submission)
    {
        $payment->load('vendorOrder.order.customer.user');
        $this->authorize('view', $payment);
        $record = $payment->submissions()->findOrFail($submission);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($record->proof_path), 404);
        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($record->proof_path), ['Content-Disposition' => 'inline; filename="payment-proof-'.$record->id.'"']);
    }
}
