<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CollectPaymentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('collect', $this->route('payment')) ?? false; }
    public function rules(): array { return ['collection_notes' => ['nullable', 'string', 'max:500']]; }
}
