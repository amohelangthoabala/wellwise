<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostRequest extends FormRequest
{
    /** Publish times are entered in the shop's own time. */
    public const TIMEZONE = 'Africa/Maseru';

    public function authorize(): bool
    {
        return $this->user()?->can('manage-content') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => str((string) ($this->input('slug') ?: $this->input('title')))->slug()->toString(),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    /**
     * Health articles go live only with an author, a review date and references,
     * as the original site required.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $post = $this->route('post');
        $publishing = $this->input('status') === ContentStatus::Published->value;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('posts', 'slug')->ignore($post instanceof Post ? $post->id : null)],
            'category' => ['nullable', 'string', 'max:64'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:100000'],
            'author' => ['nullable', 'string', 'max:255', Rule::requiredIf($publishing)],
            'reviewed_by' => ['nullable', 'string', 'max:255'],
            'reviewed_at' => ['nullable', 'date', Rule::requiredIf($publishing)],
            'references' => ['nullable', 'string', 'max:5000', Rule::requiredIf($publishing)],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['boolean'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'author.required' => 'Name the author before publishing.',
            'reviewed_at.required' => 'Add the date it was medically reviewed before publishing.',
            'references.required' => 'List the references before publishing.',
            'slug.unique' => 'Another article already uses this web address.',
        ];
    }
}
