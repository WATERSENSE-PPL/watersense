<?php

namespace App\Http\Requests;

use App\Models\WarningLetter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWarningLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses dibatasi oleh middleware role:pengawas_kawasan pada rute.
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(WarningLetter::TYPES))],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
            'follow_up_deadline' => ['nullable', 'date', 'after:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'jenis surat',
            'subject' => 'perihal',
            'body' => 'isi surat',
            'follow_up_deadline' => 'batas tindak lanjut',
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis surat: peringatan atau rekomendasi.',
            'type.in' => 'Jenis surat tidak dikenal. Pilih peringatan atau rekomendasi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'subject.max' => 'Perihal surat maksimal 150 karakter.',
            'body.required' => 'Isi surat wajib diisi.',
            'body.min' => 'Isi surat minimal 20 karakter agar pemilik usaha tahu apa yang harus dilakukan.',
            'body.max' => 'Isi surat maksimal 3000 karakter.',
            'follow_up_deadline.date' => 'Batas tindak lanjut harus berupa tanggal.',
            'follow_up_deadline.after' => 'Batas tindak lanjut harus setelah hari ini.',
        ];
    }
}
