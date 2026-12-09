<?php

namespace App\Http\Controllers;

use App\Http\Requests\{CollectPaymentRequest, ResolveRefundRequest, ReviewPaymentProofRequest};
use App\Models\{Payment, PaymentSubmission, VendorOrder};
use App\Services\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VendorPaymentController extends Controller
{
    public function __construct(private readonly ManualPaymentService $payments) {}

    private function vendor(Request $request) { return $request->user()->vendorProfile; }

    public function orders(Request $request)
    {
        $query = VendorOrder::query()
            ->with(['order.customer.user', 'payment'])
            ->where('vendor_id', $this->vendor($request)->id)
            ->latest();

        if ($request->filled('status')) $query->where('status', $request->string('status'));
        if ($request->filled('payment_status')) $query->where('payment_status', $request->string('payment_status'));

        return view('vendor.orders.index', ['orders' => $query->paginate(15)->withQueryString()]);
    }

    public function index(Request $request)
    {
        $query = PaymentSubmission::query()->with('payment.vendorOrder.order.customer.user', 'payment.vendorOrder.vendor')->whereHas('payment.vendorOrder', fn ($q) => $q->where('vendor_id', $this->vendor($request)->id));
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        return view('vendor.payments.index', ['submissions' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function review(ReviewPaymentProofRequest $request, PaymentSubmission $submission)
    {
        $result = $this->payments->verify($request->user(), $submission, $request->boolean('approve'), $request->validated('review_notes'));
        return response()->json(['message' => $request->boolean('approve') ? 'Payment proof approved.' : 'Payment proof rejected.', 'status' => $result->status->value]);
    }

    public function proof(Request $request, PaymentSubmission $submission)
    {
        $submission->load('payment.vendorOrder.vendor');
        $this->authorize('verify', $submission);
        abort_unless(Storage::disk('local')->exists($submission->proof_path), 404);
        return response()->file(Storage::disk('local')->path($submission->proof_path), ['Content-Disposition' => 'inline; filename="payment-proof-'.$submission->id.'"']);
    }

    public function collect(CollectPaymentRequest $request, Payment $payment)
    {
        $this->payments->collectCash($request->user(), $payment, $request->validated('collection_notes'));
        return response()->json(['message' => 'Cash collection recorded.']);
    }

    public function processing(Request $request, VendorOrder $vendorOrder)
    {
        $this->payments->advanceToProcessing($request->user(), $vendorOrder->load('vendor'));
        return response()->json(['message' => 'Vendor order moved to processing.']);
    }

    public function delivered(Request $request, VendorOrder $vendorOrder)
    {
        $this->payments->markDelivered($request->user(), $vendorOrder->load('vendor'));
        return response()->json(['message' => 'Vendor order marked as delivered.']);
    }

    public function refund(ResolveRefundRequest $request, Payment $payment)
    {
        $refund = $this->payments->resolveRefund($request->user(), $payment, $request->validated('idempotency_key'), $request->validated('reason'), $request->validated('provider_reference'));
        return response()->json(['message' => 'Manual refund resolution recorded. The system does not transfer funds.', 'refund_id' => $refund->id]);
    }
}
