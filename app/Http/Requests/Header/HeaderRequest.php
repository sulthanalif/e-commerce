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
            'hot_sale' => 'required|string',

            // Validasi Navbar (Array of Objects)
            'navbar'          => 'required|array',
            'navbar.*.title'  => 'required|string',
            'navbar.*.link'   => 'required|string',
            'navbar.*.route'  => 'nullable|string',

            // Validasi Jumbotron (Array of Objects dengan File/String)
            'jumbotron'                 => 'required|array',
            'jumbotron.*.title'         => 'required|string',
            'jumbotron.*.sub_title'     => 'required|string',
            'jumbotron.*.description'   => 'required|string',
            // Gambar bisa berupa File (saat upload) atau String (path lama)
            'jumbotron.*.image'         => 'nullable',
            'jumbotron.*.button'        => 'required|array',
            'jumbotron.*.button.text'   => 'nullable|string',
            'jumbotron.*.button.link'   => 'nullable|string',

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
