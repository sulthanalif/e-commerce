<?php

namespace App\Http\Requests;

use App\Models\Page;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => trim(strtolower((string) $this->input('slug')), '/ ')]);
    }

    public function rules(): array
    {
        $isRedirect = $this->input('type') === Page::TYPE_REDIRECT;

        return [
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => [
                'required', 'string', 'max:200',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/',
                Rule::unique('pages', 'slug')->ignore($this->route('page')),
                $this->notTakenByRoute(...),
            ],
            'type'             => ['required', Rule::in(Page::TYPES)],
            'redirect_to'      => [Rule::requiredIf($isRedirect), 'nullable', 'string', 'max:500', 'regex:~^(/|https?://)~i'],
            'redirect_code'    => ['required', Rule::in([301, 302])],
            'blocks'           => ['nullable', 'array', 'max:100'],
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'layout'           => ['required', Rule::in(Page::LAYOUTS)],
            'status'           => ['required', Rule::in(Page::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'        => 'URL hanya boleh huruf kecil, angka, tanda -, dan / untuk sub-halaman.',
            'slug.unique'       => 'URL ini sudah dipakai halaman lain.',
            'redirect_to.regex' => 'Tujuan redirect harus diawali / atau http(s)://.',
        ];
    }

    /** Halaman kustom dilayani lewat Route::fallback, jadi slug yang cocok dengan route lain tidak akan pernah tampil. */
    private function notTakenByRoute(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $route = Route::getRoutes()->match(Request::create('/' . $value));
            $taken = ! $route->isFallback;
        } catch (\Throwable) {
            $taken = true; // ada route di URL itu, tapi untuk method lain (mis. POST saja)
        }

        if ($taken) $fail('URL ini sudah dipakai halaman bawaan toko.');
    }
}
