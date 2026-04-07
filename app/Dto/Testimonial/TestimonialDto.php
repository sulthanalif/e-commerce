<?php

namespace App\Dto\Testimonial;

readonly class TestimonialDto
{
    public string $subtitle;
    public string $title;
    public array $list;
    public string $rating_score;
    public string $rating_count_text;
    public array $stats;

    public function __construct(array $data)
    {
        $this->subtitle          = $data['subtitle'];
        $this->title             = $data['title'];
        $this->list             = $data['list'];
        $this->rating_score      = $data['rating_score'];
        $this->rating_count_text = $data['rating_count_text'];
        $this->stats             = $data['stats'];
    }

    /**
     * Konversi ke array untuk penyimpanan database.
     */
    public function toArray(): array
    {
        return [
            'subtitle'          => $this->subtitle,
            'title'             => $this->title,
            'list'              => $this->list,
            'rating_score'      => $this->rating_score,
            'rating_count_text' => $this->rating_count_text,
            'stats'             => $this->stats,
        ];
    }
}
