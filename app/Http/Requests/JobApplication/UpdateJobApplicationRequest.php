<?php

namespace App\Http\Requests\JobApplication;

use App\Dto\JobApplication\UpdateJobApplicationDto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isAccepted = $this->input('status') === 'accepted';

        return [
            'status'             => ['required', Rule::in(['pending', 'reviewing', 'accepted', 'rejected'])],
            'interview_at'       => [$isAccepted ? 'required' : 'nullable', 'date'],
            'interview_location' => [$isAccepted ? 'required' : 'nullable', 'string', 'max:500'],
            'interview_notes'    => 'nullable|string|max:3000',
        ];
    }

    public function messages(): array
    {
        return [
            'interview_at.required'       => 'Tanggal & waktu wawancara wajib diisi saat status diterima.',
            'interview_location.required' => 'Tempat/lokasi wawancara wajib diisi saat status diterima.',
        ];
    }

    public function toDto(): UpdateJobApplicationDto
    {
        return new UpdateJobApplicationDto($this->validated());
    }
}
