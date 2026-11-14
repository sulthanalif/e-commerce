<?php

namespace App\Http\Requests\Header;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Header\HeaderDto;

class HeaderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Pastikan hanya Admin yang bisa lewat sini
    }

    public function rules(): array
    {
        return [
            'number'   => 'required|string',
            'email'    => 'required|email',
            'day_open' => 'required|string',
            'hot_sale'          => 'required|array',
            'hot_sale.*.icon'   => 'nullable|string',
            'hot_sale.*.title'  => 'required|string',
            'hot_sale.*.value'  => 'nullable|string',

            // Validasi Navbar (Array of Objects with optional sections)
            'navbar'                              => 'required|array',
            'navbar.*.title'                      => 'required|string',
            'navbar.*.link'                       => 'required|string',
            'navbar.*.is_sale'                    => 'nullable|boolean',
            'navbar.*.is_highlight'               => 'nullable|boolean',
            'navbar.*.is_active'                  => 'nullable|boolean',
            'navbar_style'                        => 'nullable|array',
            'navbar_style.variant'                => 'required_with:navbar_style|in:a,b,c,d',
            'navbar_style.active_color'           => ['required_with:navbar_style', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'navbar_style.highlight_color'        => ['required_with:navbar_style', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'navbar.*.sections'                   => 'nullable|array',
            'navbar.*.sections.*.label'           => 'nullable|string',
            'navbar.*.sections.*.cols'            => 'nullable|integer|min:1|max:6',
            'navbar.*.sections.*.items'           => 'nullable|array',
            'navbar.*.sections.*.items.*.icon'    => 'nullable|string',
            'navbar.*.sections.*.items.*.title'   => 'nullable|string',
            'navbar.*.sections.*.items.*.desc'    => 'nullable|string',
            'navbar.*.sections.*.items.*.link'    => 'nullable|string',

            // Validasi Jumbotron (Array of Objects dengan File/String)
            // Stat bar: dipindah ke sini dari halaman Gaming PC karena tampilnya
            // memang di dalam hero. Boleh kosong — frontend punya nilai bawaan.
            'stats'                       => 'nullable|array',
            'stats.*.label'               => 'required|string|max:50',
            'stats.*.value'               => 'required|string|max:20',

            'jumbotron'                   => 'required|array',
            'jumbotron.*.title'           => 'nullable|string',
            'jumbotron.*.title_accent'    => 'nullable|string',
            'jumbotron.*.sub_title'       => 'nullable|string',
            'jumbotron.*.label_icon'      => 'nullable|string',
            'jumbotron.*.description'     => 'nullable|string',
            // Gambar bisa berupa File (saat upload) atau String (path lama)
            'jumbotron.*.image'           => 'nullable',
            'jumbotron.*.button'          => 'nullable|array',
            'jumbotron.*.button.text'     => 'nullable|string',
            'jumbotron.*.button.link'     => 'nullable|string',
            'jumbotron.*.button.icon'     => 'nullable|string',
            'jumbotron.*.button2'         => 'nullable|array',
            'jumbotron.*.button2.text'    => 'nullable|string',
            'jumbotron.*.button2.link'    => 'nullable|string',
            'jumbotron.*.button2.icon'    => 'nullable|string',
            'jumbotron.*.button2.is_wa'   => 'nullable|boolean',
            // Posisi tombol di banner desktop, persen dari kiri dan atas. null = di blok teks.
            'jumbotron.*.button.pos'      => 'nullable|array',
            'jumbotron.*.button.pos.x'    => 'required_with:jumbotron.*.button.pos|numeric|between:0,100',
            'jumbotron.*.button.pos.y'    => 'required_with:jumbotron.*.button.pos|numeric|between:0,100',
            'jumbotron.*.button2.pos'     => 'nullable|array',
            'jumbotron.*.button2.pos.x'   => 'required_with:jumbotron.*.button2.pos|numeric|between:0,100',
            'jumbotron.*.button2.pos.y'   => 'required_with:jumbotron.*.button2.pos|numeric|between:0,100',

            // Validasi Footer (Array of Objects)
            'footer'            => 'required|array',
            'footer.*.icon'     => 'required|string',
            'footer.*.title'    => 'required|string',
            'footer.*.sub_title' => 'required|string',
        ];
    }

    /**
     * Membersihkan data sebelum dikirim ke DTO
     */
    public function toDto(): HeaderDto
    {
        $data = $this->validated();

        // Kita hapus 'preview_url' dari tiap jumbotron karena itu hanya konsumsi Frontend
        // dan tidak perlu disimpan ke database kerajaan.
        if (isset($data['jumbotron'])) {
            foreach ($data['jumbotron'] as $key => $item) {
                unset($data['jumbotron'][$key]['preview_url']);
            }
        }

        return new HeaderDto($data);
    }
}
