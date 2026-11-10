<?php

use App\Dto\Header\HeaderDto;
use App\Http\Requests\Header\HeaderRequest;
use Illuminate\Support\Facades\Validator;

function headerPayload(array $overrides = []): array
{
    return $overrides + [
        'number' => '0812', 'email' => 'a@b.co', 'day_open' => 'Senin',
        'hot_sale' => [['title' => 'x']],
        'navbar' => [
            ['title' => 'Promo', 'link' => '/promo', 'is_highlight' => '1'],
            ['title' => 'Blog', 'link' => '/blog', 'is_highlight' => '0'],
            ['title' => 'Lama', 'link' => '/lama'],
        ],
        'jumbotron' => [['title' => 'x']],
        'footer' => [['icon' => 'i', 'title' => 't', 'sub_title' => 's']],
    ];
}

function headerDto(array $overrides = []): HeaderDto
{
    return new HeaderDto(Validator::make(headerPayload($overrides), (new HeaderRequest)->rules())->validate());
}

test('navbar highlight survives validation and is cast to a boolean', function () {
    expect(headerDto()->navbar->pluck('is_highlight')->all())->toBe([true, false, false]);
});

test('navbar style is kept, and stays optional for older rows', function () {
    $style = ['variant' => 'b', 'active_color' => '#1E3A8A', 'highlight_color' => '#f97316'];

    expect(headerDto(['navbar_style' => $style])->navbar_style)->toBe($style)
        ->and(headerDto()->navbar_style)->toBeNull();
});

test('navbar style rejects unknown variants and values that are not hex colors', function (array $style, string $field) {
    $validator = Validator::make(headerPayload(['navbar_style' => $style]), (new HeaderRequest)->rules());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has("navbar_style.$field"))->toBeTrue();
})->with([
    [['variant' => 'z', 'active_color' => '#000000', 'highlight_color' => '#000000'], 'variant'],
    [['variant' => 'a', 'active_color' => 'red', 'highlight_color' => '#000000'], 'active_color'],
    [['variant' => 'a', 'active_color' => '#000000', 'highlight_color' => '#000;x'], 'highlight_color'],
]);
