<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveIncidentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'resolution_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_notes.required' => 'Catatan penyelesaian wajib diisi.',
            'resolution_notes.string' => 'Catatan penyelesaian harus berupa teks.',
            'resolution_notes.min' => 'Catatan penyelesaian minimal 5 karakter.',
            'resolution_notes.max' => 'Catatan penyelesaian maksimal 1000 karakter.',
        ];
    }
}
