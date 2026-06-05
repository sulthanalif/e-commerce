<?php

namespace App\Dto\JobApplication;

use Illuminate\Http\UploadedFile;

readonly class StoreJobApplicationDto
{
    public string $job_posting_id;
    public string $name;
    public string $email;
    public string $phone;
    public UploadedFile $cv;
    public ?string $portfolio_url;
    public ?string $cover_letter;

    public function __construct(string $postingId, array $data)
    {
        $this->job_posting_id = $postingId;
        $this->name           = $data['name'];
        $this->email          = $data['email'];
        $this->phone          = $data['phone'];
        $this->cv             = $data['cv'];
        $this->portfolio_url  = $data['portfolio_url'] ?? null;
        $this->cover_letter   = $data['cover_letter'] ?? null;
    }
}
