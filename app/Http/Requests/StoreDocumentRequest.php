<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'type' => ['required', 'string', 'max:100'],
            'number' => ['nullable', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:255'],
            'sender' => ['required', 'string', 'max:150'],
            'recipient' => ['required', 'string', 'max:150'],
            'host_id' => ['nullable', Rule::exists('hosts', 'id')->where(fn ($q) => \App\Models\Branch::currentId() === null ? $q : $q->where('branch_id', \App\Models\Branch::currentId()))],
            'courier' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'logged_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(5)->toDateTimeString()],
        ];

        // Arah dokumen ditetapkan saat dicatat dan tidak bisa diubah lewat edit.
        if ($this->isMethod('post')) {
            $rules['direction'] = ['required', Rule::in(array_keys(Document::DIRECTIONS))];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'direction' => 'arah dokumen', 'type' => 'jenis dokumen', 'number' => 'nomor dokumen',
            'subject' => 'perihal', 'sender' => 'pengirim', 'recipient' => 'penerima',
            'host_id' => 'penanggung jawab', 'courier' => 'kurir', 'notes' => 'catatan', 'logged_at' => 'tanggal dan jam',
        ];
    }
}
