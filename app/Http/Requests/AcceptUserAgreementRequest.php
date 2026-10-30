<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptUserAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'acknowledgment' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'acknowledgment.required' => 'You must acknowledge the Privacy Policy and agree to the Terms of Use before continuing.',
            'acknowledgment.accepted' => 'You must acknowledge the Privacy Policy and agree to the Terms of Use before continuing.',
        ];
    }
}
