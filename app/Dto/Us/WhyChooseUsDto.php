<?php

namespace App\Dto\Us;

readonly class WhyChooseUsDto
{
    public string $subtitle;
    public string $title;
    public string $description;
    public array $features;
    public string $consultation_title;
    public string $consultation_description;
    public string $consultation_button_text;
    public string $consultation_button_link;

    public function __construct(array $data)
    {
        $this->subtitle                 = $data['subtitle'];
        $this->title                    = $data['title'];
        $this->description              = $data['description'];

        // Memastikan features tersimpan sebagai array murni
        $this->features                 = $data['features'];

        $this->consultation_title       = $data['consultation_title'];
        $this->consultation_description = $data['consultation_description'];
        $this->consultation_button_text = $data['consultation_button_text'];
        $this->consultation_button_link = $data['consultation_button_link'];
    }

    /**
     * Konversi ke array untuk penyimpanan database.
     */
    public function toArray(): array
    {
        return [
            'subtitle'                  => $this->subtitle,
            'title'                     => $this->title,
            'description'               => $this->description,
            'features'                  => $this->features,
            'consultation_title'        => $this->consultation_title,
            'consultation_description'  => $this->consultation_description,
            'consultation_button_text'  => $this->consultation_button_text,
            'consultation_button_link'  => $this->consultation_button_link,
        ];
    }
}
