<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClipperJobRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string|max:5000',
            'video_url'          => 'nullable|url|max:500',
            'deadline'           => 'required|date|after:today',
            'rate_per_thousand'  => 'nullable|numeric|min:0|max:9999999',
            'status'             => 'required|in:draft,active,closed',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'     => 'Judul wajib diisi.',
            'deadline.required'  => 'Deadline wajib diisi.',
            'deadline.after'     => 'Deadline harus setelah hari ini.',
            'status.in'          => 'Status tidak valid.',
        ];
    }
}
