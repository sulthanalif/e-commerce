<?php

namespace App\Http\Requests\JobApplication;

use App\Dto\JobApplication\StoreJobApplicationDto;
use App\Models\JobApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'phone'         => 'required|string|max:20',
            'cv'            => 'required|file|mimes:pdf|max:5120',
            'portfolio_url' => 'nullable|url|max:500',
            'cover_letter'  => 'nullable|string|max:5000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $postingId = $this->route('id') ?? $this->route('posting');
            $email     = $this->input('email');

            if ($postingId && $email) {
                $exists = JobApplication::where('job_posting_id', $postingId)
                    ->where('email', $email)
                    ->exists();

                if ($exists) {
                    $v->errors()->add('email', 'Email ini sudah pernah melamar untuk posisi yang sama.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'cv.mimes' => 'CV harus berformat PDF.',
            'cv.max'   => 'Ukuran CV maksimal 5MB.',
        ];
    }

    public function toDto(string $postingId): StoreJobApplicationDto
    {
        return new StoreJobApplicationDto($postingId, $this->validated());
    }
}
