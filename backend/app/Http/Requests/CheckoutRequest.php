<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->hasRole('customer') === true; }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
            'quote_hash' => ['required', 'string', 'size:64'],
            'acknowledge_quote' => ['sometimes', 'boolean'],
            'address_id' => ['nullable', 'integer'],
            'address' => ['nullable', 'array'],
            'address.label' => ['nullable', 'string', 'max:80'],
            'address.recipient_name' => ['nullable', 'string', 'max:160'],
            'address.phone' => ['nullable', 'string', 'max:32'],
            'address.line1' => ['nullable', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:120'],
            'address.province' => ['nullable', 'string', 'max:120'],
            'address.postal_code' => ['nullable', 'string', 'max:16'],
            'address.country_code' => ['nullable', 'string', 'size:2'],
            'vendors' => ['required', 'array', 'min:1'],
            'vendors.*.vendor_id' => ['required', 'integer'],
            'vendors.*.fulfillment_method' => ['required', 'string', 'in:delivery,pickup'],
            'vendors.*.payment_method_id' => ['required', 'integer'],
            'vendors.*.delivery_details' => ['nullable', 'array'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
