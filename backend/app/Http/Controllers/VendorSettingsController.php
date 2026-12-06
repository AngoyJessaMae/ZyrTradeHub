<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethodType;
use App\Models\VendorFulfillmentSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VendorSettingsController extends Controller
{
    private function vendor(Request $request) { return $request->user()->vendorProfile; }

    public function edit(Request $request)
    {
        $vendor = $this->vendor($request);
        return view('vendor.settings', ['setting' => $vendor->fulfillmentSettings ?: new VendorFulfillmentSetting(['fulfillment_methods' => ['delivery', 'pickup']]), 'paymentMethods' => $vendor->paymentMethods()->latest()->get()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['carrier_name' => ['nullable', 'string', 'max:80'], 'flat_shipping_fee' => ['required', 'numeric', 'min:0'], 'processing_days' => ['required', 'integer', 'min:0', 'max:90'], 'estimated_delivery_days' => ['required', 'integer', 'min:0', 'max:180'], 'fulfillment_methods' => ['required', 'array', 'min:1'], 'fulfillment_methods.*' => ['string', Rule::in(['delivery', 'pickup'])], 'pickup_instructions' => ['nullable', 'string', 'max:500']]);
        $this->vendor($request)->fulfillmentSettings()->updateOrCreate(['vendor_id' => $this->vendor($request)->id], $data + ['is_active' => true]);
        return back()->with('success', 'Fulfillment settings updated.');
    }

    public function storePaymentMethod(Request $request)
    {
        $data = $request->validate(['type' => ['required', Rule::enum(PaymentMethodType::class)], 'provider' => ['required', 'string', 'max:80'], 'customer_instructions' => ['required', 'string', 'max:1000'], 'account_name' => ['nullable', 'string', 'max:160'], 'account_last4' => ['nullable', 'digits:4']]);
        $this->vendor($request)->paymentMethods()->create($data + ['is_active' => true, 'is_default' => ! $this->vendor($request)->paymentMethods()->exists()]);
        return back()->with('success', 'Payment method added.');
    }
}
