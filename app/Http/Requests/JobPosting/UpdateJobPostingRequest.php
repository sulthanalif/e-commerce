<?php

namespace App\Http\Requests\JobPosting;

use App\Dto\JobPosting\UpdateJobPostingDto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobPostingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'job_category_id' => 'required|exists:job_categories,id',
            'title'           => 'required|string|max:255',
            'employment_type' => ['required', Rule::in(['full-time', 'part-time', 'internship', 'freelance', 'contract'])],
            'location_type'   => ['required', Rule::in(['on-site', 'remote', 'hybrid'])],
            'location'        => 'nullable|string|max:255',
            'description'     => 'required|string',
            'requirements'    => 'required|string',
            'benefits'        => 'nullable|string',
            'salary_range'    => 'nullable|string|max:100',
            'quota'           => 'required|integer|min:1',
            'published_at'    => 'nullable|date',
            'expired_at'      => 'nullable|date|after_or_equal:published_at',
            'is_active'       => 'boolean',
        ];
    }

    public function toDto(): UpdateJobPostingDto
    {
        return new UpdateJobPostingDto($this->validated());
    }
}
