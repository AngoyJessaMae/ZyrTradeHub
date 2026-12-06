<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('submit', $this->route('payment')) ?? false; }
    public function rules(): array { return ['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'], 'reference_number' => ['nullable', 'string', 'max:120']]; }
}
