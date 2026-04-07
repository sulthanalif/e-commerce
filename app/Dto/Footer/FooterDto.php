<?php

namespace App\Dto\Footer;

use Illuminate\Http\UploadedFile;

readonly class FooterDto
{
    public ?UploadedFile $logo;
    public string $description;
    public array $social_links;
    public string $phone;
    public string $email;
    public string $opening_hours;
    public string $address;
    public array $menu_columns;
    public array $brand_ids;
    public string $copyright;
    public array $policy_links;

    public function __construct(array $data)
    {
        $this->logo             = $data['logo'] ?? null;
        $this->description      = $data['description'];
        $this->social_links     = $data['social_links'] ?? [];
        $this->phone            = $data['phone'];
        $this->email            = $data['email'];
        $this->opening_hours    = $data['opening_hours'];
        $this->address          = $data['address'];
        $this->menu_columns     = $data['menu_columns'];
        $this->brand_ids        = $data['brand_ids'] ?? [];
        $this->copyright        = $data['copyright'];
        $this->policy_links     = $data['policy_links'] ?? [];
    }

    /**
     * Konversi ke array untuk penyimpanan database.
     */
    public function toArray(): array
    {
        return [
            'description'   => $this->description,
            'social_links'  => $this->social_links,
            'phone'         => $this->phone,
            'email'         => $this->email,
            'opening_hours' => $this->opening_hours,
            'address'       => $this->address,
            'menu_columns'  => $this->menu_columns,
            'brand_ids'     => $this->brand_ids,
            'copyright'     => $this->copyright,
            'policy_links'  => $this->policy_links,
        ];
    }
}
