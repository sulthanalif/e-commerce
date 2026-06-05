<?php

namespace App\Dto\JobApplication;

readonly class UpdateJobApplicationDto
{
    public string $status;
    public ?string $interview_at;
    public ?string $interview_location;
    public ?string $interview_notes;

    public function __construct(array $data)
    {
        $this->status             = $data['status'];
        $this->interview_at       = $data['interview_at'] ?? null;
        $this->interview_location = $data['interview_location'] ?? null;
        $this->interview_notes    = $data['interview_notes'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'status'             => $this->status,
            'interview_at'       => $this->interview_at,
            'interview_location' => $this->interview_location,
            'interview_notes'    => $this->interview_notes,
        ];
    }
}
