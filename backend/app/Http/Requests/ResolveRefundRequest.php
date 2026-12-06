<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveRefundRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('refund', $this->route('payment')) ?? false; }
    public function rules(): array { return ['idempotency_key' => ['required', 'string', 'max:128'], 'reason' => ['required', 'string', 'max:500'], 'provider_reference' => ['nullable', 'string', 'max:160']]; }
}
