<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:10', 'max:24'],
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
            'name' => ['nullable', 'string', 'max:120'],
            'device_id' => ['nullable', 'string', 'max:128'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'in:web,android,ios'],
            'referral_code' => ['nullable', 'string', 'max:24'],
        ];
    }
}
