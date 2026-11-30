<?php

namespace App\Http\Requests\Author;

use Illuminate\Foundation\Http\FormRequest;

class AuthorApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isBlocked();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pen_name' => ['required', 'string', 'min:2', 'max:191'],
            'pen_name_en' => ['nullable', 'string', 'max:191'],
            'bio' => ['required', 'string', 'min:10', 'max:2000'],
            'bkash_number' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'nid_number' => ['nullable', 'string', 'min:10', 'max:32'],
            'type' => ['nullable', 'string', 'in:author,publisher'],
            'id_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
