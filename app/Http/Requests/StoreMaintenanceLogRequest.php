<?php

namespace App\Http\Requests;

use App\Models\Incident;
use App\Models\MaintenanceLog;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses dibatasi oleh middleware role:teknisi_operasional pada rute.
        return true;
    }

    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'incident_id' => [
                'nullable',
                'integer',
                'exists:incidents,id',
                function (string $attribute, mixed $value, Closure $fail) {
                    $incident = Incident::find($value);

                    if ($incident && (int) $incident->device_id !== (int) $this->input('device_id')) {
                        $fail('Insiden yang dipilih bukan milik perangkat ini.');
                    }
                },
            ],
            'performed_at' => ['required', 'date', 'before_or_equal:today'],
            'action' => ['required', 'string', 'max:150'],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
            'result' => ['required', Rule::in(array_keys(MaintenanceLog::RESULTS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'device_id' => 'perangkat',
            'incident_id' => 'insiden',
            'performed_at' => 'tanggal pengerjaan',
            'action' => 'tindakan',
            'details' => 'rincian pekerjaan',
            'result' => 'hasil',
        ];
    }

    public function messages(): array
    {
        return [
            'device_id.required' => 'Pilih perangkat yang diperbaiki.',
            'device_id.exists' => 'Perangkat yang dipilih tidak ditemukan.',
            'incident_id.exists' => 'Insiden yang dipilih tidak ditemukan.',
            'performed_at.required' => 'Tanggal pengerjaan wajib diisi.',
            'performed_at.date' => 'Tanggal pengerjaan harus berupa tanggal.',
            'performed_at.before_or_equal' => 'Tanggal pengerjaan tidak boleh di masa depan.',
            'action.required' => 'Tindakan yang dilakukan wajib diisi.',
            'action.max' => 'Tindakan maksimal 150 karakter.',
            'details.required' => 'Rincian pekerjaan wajib diisi.',
            'details.min' => 'Rincian pekerjaan minimal 10 karakter agar riwayatnya berguna.',
            'details.max' => 'Rincian pekerjaan maksimal 2000 karakter.',
            'result.required' => 'Pilih hasil pekerjaan.',
            'result.in' => 'Hasil pekerjaan tidak dikenal. Pilih selesai, sebagian, atau perlu tindak lanjut.',
        ];
    }
}
