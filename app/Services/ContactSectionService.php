<?php

namespace App\Services;

use App\Models\ContactSection;

class ContactSectionService
{
    public function getOrCreate(): ContactSection
    {
        $data = ContactSection::firstOrCreate([]);

        // Kunci array yang tidak berurut diserialkan PHP sebagai object JSON,
        // bukan array — di frontend `.length` jadi undefined dan daftarnya
        // diam-diam tidak dirender. Masalah yang sama pernah menghilangkan
        // banner hero (lihat HeaderService).
        foreach (['hours', 'topics', 'social_links'] as $key) {
            if (is_array($data->{$key})) {
                $data->{$key} = array_values($data->{$key});
            }
        }

        return $data;
    }

    public function update(array $payload): ContactSection
    {
        $data = $this->getOrCreate();

        $payload['hours']  = array_values($payload['hours'] ?? []);
        $payload['topics'] = array_values($payload['topics'] ?? []);
        $payload['social_links'] = array_values($payload['social_links'] ?? []);

        $data->update($payload);

        return $data->fresh();
    }
}
