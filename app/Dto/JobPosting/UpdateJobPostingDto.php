<?php

namespace App\Dto\JobPosting;

readonly class UpdateJobPostingDto
{
    public string $job_category_id;
    public string $title;
    public string $employment_type;
    public string $location_type;
    public ?string $location;
    public string $description;
    public string $requirements;
    public ?string $benefits;
    public ?string $salary_range;
    public int $quota;
    public ?string $published_at;
    public ?string $expired_at;
    public bool $is_active;

    public function __construct(array $data)
    {
        $this->job_category_id = $data['job_category_id'];
        $this->title           = $data['title'];
        $this->employment_type = $data['employment_type'];
        $this->location_type   = $data['location_type'];
        $this->location        = $data['location'] ?? null;
        $this->description     = $data['description'];
        $this->requirements    = $data['requirements'];
        $this->benefits        = $data['benefits'] ?? null;
        $this->salary_range    = $data['salary_range'] ?? null;
        $this->quota           = (int) ($data['quota'] ?? 1);
        $this->published_at    = $data['published_at'] ?? null;
        $this->expired_at      = $data['expired_at'] ?? null;
        $this->is_active       = (bool) ($data['is_active'] ?? true);
    }

    public function toArray(): array
    {
        return [
            'job_category_id' => $this->job_category_id,
            'title'           => $this->title,
            'employment_type' => $this->employment_type,
            'location_type'   => $this->location_type,
            'location'        => $this->location,
            'description'     => $this->description,
            'requirements'    => $this->requirements,
            'benefits'        => $this->benefits,
            'salary_range'    => $this->salary_range,
            'quota'           => $this->quota,
            'published_at'    => $this->published_at,
            'expired_at'      => $this->expired_at,
            'is_active'       => $this->is_active,
        ];
    }
}
