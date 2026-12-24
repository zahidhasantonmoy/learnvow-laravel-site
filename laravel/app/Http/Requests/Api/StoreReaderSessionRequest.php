<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreReaderSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'book_slug' => ['required', 'string', 'max:191', 'exists:books,slug'],
            'chapter' => ['nullable', 'integer', 'min:1'],
            'cfi' => ['nullable', 'string', 'max:500'],
        ];
    }
}
