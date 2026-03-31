<?php

namespace App\Dto\Header;

use Illuminate\Support\Collection;

readonly class HeaderDto
{
    public readonly string $number;
    public readonly string $email;
    public readonly string $day_open;
    public readonly string $hot_sale;
    public readonly Collection $navbar;
    public readonly Collection $jumbotron;
    public readonly Collection $footer;

    public function __construct(
        public array $data
    ) {
        $this->number = $data['number'];
        $this->email = $data['email'];
        $this->day_open = $data['day_open'];
        $this->hot_sale = $data['not_sale'];
        $this->navbar = $data['navbar'];
        $this->jumbotron = $data['jumbotron'];
        $this->footer = $data['footer'];

    }
}
