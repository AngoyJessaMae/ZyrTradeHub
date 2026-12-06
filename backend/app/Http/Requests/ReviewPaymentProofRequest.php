<?php

namespace App\Http\Requests;

use App\Models\PaymentSubmission;
use Illuminate\Foundation\Http\FormRequest;

class ReviewPaymentProofRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('verify', $this->route('submission')) ?? false; }
    public function rules(): array { return ['approve' => ['required', 'boolean'], 'review_notes' => ['nullable', 'string', 'max:1000', 'required_if:approve,0']]; }
}
