<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlogPostRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $postId = $this->route('post');

        return [
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255', Rule::unique('blog_posts', 'slug')->ignore($postId)],
            'excerpt'          => ['nullable', 'string', 'max:500'],
            'content'          => ['required', 'string'],
            'featured_image'   => ['nullable', 'image', 'max:2048'],
            'is_featured'      => ['boolean'],
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'campaign_name'    => ['nullable', 'string', 'max:100'],
            'status'           => ['required', Rule::in(['draft', 'published'])],
            'published_at'     => ['nullable', 'date'],
            'category_ids'     => ['nullable', 'array'],
            'category_ids.*'   => ['string', 'max:100'],
            'categories'       => ['nullable', 'array'],
            'categories.*'     => ['string', 'max:100'],
            'tag_ids'          => ['nullable', 'array'],
            'tag_ids.*'        => ['string', 'max:100'],
            'tags'             => ['nullable', 'array'],
            'tags.*'           => ['string', 'max:100'],
        ];
    }
}
