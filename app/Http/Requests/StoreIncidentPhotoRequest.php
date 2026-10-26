<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentPhotoRequest extends FormRequest
{
    /**
     * Aturan mimetypes (bukan mimes/image) dipakai agar validasi
     * cukup memeriksa tipe MIME berkas dan tidak memuat ekstensi GD.
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Foto bukti wajib diunggah.',
            'photo.file' => 'Foto bukti harus berupa berkas.',
            'photo.mimetypes' => 'Foto bukti harus berformat JPG atau PNG.',
            'photo.max' => 'Ukuran foto bukti maksimal 2 MB.',
        ];
    }
}
