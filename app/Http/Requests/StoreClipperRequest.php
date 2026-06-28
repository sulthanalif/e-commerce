<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClipperRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'clipper_job_id'       => 'required|ulid|exists:clipper_jobs,id',
            'title'                => 'required|string|max:255',
            'description'          => 'nullable|string|max:2000',
            'video_url'            => ['required', 'url', 'max:500', Rule::unique('clipper_submissions', 'video_url')],
            'submitted_view_count' => 'nullable|integer|min:0|max:999999999',
            'proof_screenshot'     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'clipper_job_id.required'      => 'Job wajib dipilih.',
            'clipper_job_id.exists'        => 'Job tidak ditemukan.',
            'title.required'               => 'Judul wajib diisi.',
            'video_url.required'           => 'Link video wajib diisi.',
            'video_url.url'                => 'Format link video tidak valid.',
            'video_url.unique'             => 'Link video ini sudah pernah disubmit sebelumnya.',
            'submitted_view_count.integer' => 'Jumlah views harus berupa angka.',
            'proof_screenshot.image'       => 'File bukti harus berupa gambar.',
            'proof_screenshot.max'         => 'Ukuran gambar maksimal 5MB.',
        ];
    }
}
