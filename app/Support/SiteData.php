<?php

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\Event;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;

/**
 * The shapes the public site's React pages receive. Keeping them here means
 * private columns (event joining details, stock audit, etc.) never leak by accident.
 */
class SiteData
{
    /** Settings the public layout needs. Payment instructions are only sent to checkout. */
    public const PUBLIC_SETTINGS = [
        'announcement', 'headline', 'contact_email', 'whatsapp', 'instagram', 'facebook',
        'portrait', 'logo', 'partnership_document', 'sales_open',
    ];

    /** @return array<string, mixed> */
    public static function settings(): array
    {
        return Setting::query()->whereIn('key', self::PUBLIC_SETTINGS)->pluck('value', 'key')->all();
    }

    /** @return array<string, mixed> */
    public static function product(Product $product, bool $withReviews = false): array
    {
        $data = [
            'slug' => $product->slug,
            'title' => $product->title,
            'category' => $product->category,
            'format' => $product->format,
            'description' => $product->description,
            'faq' => $product->faq,
            'price' => (float) $product->price_zar,
            'digital' => $product->is_digital,
            'stock' => $product->stock,
            'available' => $product->available_from?->toDateString(),
            'released' => $product->isReleased(),
            'images' => $product->images->map(fn (ProductImage $image) => ['url' => $image->url(), 'alt' => $image->alt])->all(),
        ];

        if ($withReviews) {
            $data['reviews'] = $product->reviews()->where('status', ReviewStatus::Approved)->latest()
                ->get(['body', 'display_name'])->toArray();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function event(Event $event, bool $full = false): array
    {
        $data = [
            'slug' => $event->slug,
            'title' => $event->title,
            'summary' => $event->summary,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'location' => $event->is_online ? 'Online' : $event->location,
            'image' => $event->imageUrl(),
            'fee' => (float) $event->fee_zar,
        ];

        if ($full) {
            $data += [
                'description' => $event->description,
                'eligibility' => $event->eligibility,
                'deadline' => ($event->registration_deadline ?? $event->starts_at)?->toIso8601String(),
                'capacity' => $event->capacity,
                'places_left' => $event->placesLeft(),
                'open' => $event->isOpenForRegistration(),
                'speakers' => $event->speakers->map->only(['name', 'role', 'bio'])->all(),
            ];
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function post(Post $post, bool $full = false): array
    {
        $data = [
            'slug' => $post->slug,
            'title' => $post->title,
            'category' => $post->category,
            'excerpt' => $post->excerpt,
            'image' => $post->image,
            'published_at' => $post->published_at?->toDateString(),
        ];

        if ($full) {
            $data += [
                'body' => $post->body,
                'author' => $post->author,
                'reviewed_at' => $post->reviewed_at?->toDateString(),
                'references' => $post->references,
            ];
        }

        return $data;
    }
}
