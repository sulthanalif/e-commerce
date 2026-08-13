<?php

namespace App\Dto\Header;

use Illuminate\Support\Collection;

readonly class HeaderDto
{
    public string $number;
    public string $email;
    public string $day_open;
    public array $hot_sale;
    public Collection $navbar;
    public Collection $jumbotron;
    public Collection $stats;
    public Collection $footer;

    public function __construct(array $data)
    {
        $this->number = $data['number'];
        $this->email = $data['email'];
        $this->day_open = $data['day_open'];

        $this->hot_sale = $data['hot_sale'];

        $this->navbar = collect($data['navbar'])->map(fn ($nav) => array_merge($nav, [
            'is_sale' => (bool) ($nav['is_sale'] ?? false),
        ]));
        $this->jumbotron = collect($data['jumbotron']);
        $this->stats = collect($data['stats'] ?? []);
        $this->footer = collect($data['footer']);
    }
}
