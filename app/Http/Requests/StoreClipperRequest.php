<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClipperRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'video_url'   => ['required', 'url', 'max:500', Rule::unique('clipper_submissions', 'video_url')],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'     => 'Judul wajib diisi.',
            'video_url.required' => 'Link video wajib diisi.',
            'video_url.url'      => 'Format link video tidak valid.',
            'video_url.unique'   => 'Link video ini sudah pernah disubmit sebelumnya.',
        ];
    }
}
