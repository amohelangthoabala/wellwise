<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\EventStatus;
use App\Enums\ProductStatus;
use App\Models\Currency;
use App\Models\DeliveryMethod;
use App\Models\Event;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Starter data carried over from the original Supabase build (supabase/migrations/001_store.sql).
 * Safe to run more than once: every row is matched on its natural key.
 */
class WellWiseSeeder extends Seeder
{
    public function run(): void
    {
        $this->currencies();
        $this->products();
        $this->deliveryMethods();
        $this->events();
        $this->pages();
        $this->settings();
    }

    private function currencies(): void
    {
        // The loti is pegged 1:1 to the rand; the rate stays editable in the admin.
        Currency::updateOrCreate(['code' => 'ZAR'], ['name' => 'South African rand', 'symbol' => 'R', 'rate_from_zar' => 1]);
        Currency::updateOrCreate(['code' => 'LSL'], ['name' => 'Lesotho loti', 'symbol' => 'M', 'rate_from_zar' => 1]);
    }

    private function products(): void
    {
        $book = 'An approachable guide to puberty, body changes, menstrual hygiene and managing periods, including when to ask for help.';

        Product::updateOrCreate(['slug' => 'paperback'], [
            'title' => 'My First Period',
            'format' => 'A5 paperback',
            'description' => $book,
            'price_zar' => 185,
            'is_digital' => false,
            'stock' => 250,
            'low_stock_threshold' => 20,
            'available_from' => '2027-01-01',
            'status' => ProductStatus::Published,
            'sort' => 1,
        ]);

        Product::updateOrCreate(['slug' => 'ebook'], [
            'title' => 'My First Period',
            'format' => 'PDF e-book',
            'description' => 'The digital guide to puberty, periods, menstrual hygiene and asking for help. Read on your phone, tablet or computer.',
            'price_zar' => 150,
            'is_digital' => true,
            'stock' => null,
            'available_from' => '2027-01-01',
            'status' => ProductStatus::Published,
            'sort' => 2,
        ]);

        // Planned range: drafts with no price until WellWise confirms them.
        $planned = [
            'journal' => 'My Growing Up Journal',
            'duo' => 'Growing Up Duo',
            'box' => 'Complete Growing Up Box',
            'period-box' => 'First Period Box',
            'parent' => 'Raising Her',
            'guides' => 'Women’s health guides',
            'tickets' => 'Educational workshop tickets',
        ];

        $sort = 10;
        foreach ($planned as $slug => $title) {
            Product::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'status' => ProductStatus::Draft,
                'sort' => $sort++,
            ]);
        }
    }

    private function deliveryMethods(): void
    {
        // Inactive with no rate until WellWise confirms pricing, exactly as in the original build.
        $methods = [
            ['code' => 'maseru', 'country' => 'Lesotho', 'label' => 'Maseru collection', 'requires_address' => false],
            ['code' => 'local', 'country' => 'Lesotho', 'label' => 'Lesotho delivery', 'requires_address' => true],
            ['code' => 'courier', 'country' => 'South Africa', 'label' => 'South African courier', 'requires_address' => true],
            ['code' => 'other', 'country' => 'Lesotho', 'label' => 'Approved collection', 'requires_address' => false],
        ];

        foreach ($methods as $sort => $method) {
            DeliveryMethod::firstOrCreate(['code' => $method['code']], $method + ['is_active' => false, 'sort' => $sort]);
        }
    }

    private function events(): void
    {
        $events = [
            'fellowship' => ['title' => 'Virtual fellowship', 'fee_zar' => 500, 'is_online' => true],
            'summit' => ['title' => 'WellWise Girls Club Summit', 'fee_zar' => 0, 'is_online' => false],
            'brunch' => ['title' => 'Growing Together: Mommy & Me Brunch', 'fee_zar' => 0, 'is_online' => false],
            'workshop' => ['title' => 'My First Period workshop', 'fee_zar' => 0, 'is_online' => false],
        ];

        foreach ($events as $slug => $event) {
            Event::firstOrCreate(['slug' => $slug], $event + ['status' => EventStatus::Draft]);
        }
    }

    private function pages(): void
    {
        // Policy text still lives in the original site.tsx; it is moved here when the pages are ported.
        $pages = [
            'privacy' => 'Privacy policy',
            'terms' => 'Terms and conditions',
            'delivery' => 'Delivery policy',
            'returns' => 'Returns policy',
            'digital' => 'Digital product policy',
        ];

        foreach ($pages as $slug => $title) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'status' => ContentStatus::Draft]);
        }
    }

    private function settings(): void
    {
        $defaults = [
            'announcement' => 'My First Period — Available from 1 January 2027.',
            'headline' => 'Empowering girls. Educating women. Changing conversations.',
            'contact_email' => '',
            'whatsapp' => '',
            'instagram' => '',
            'facebook' => '',
            'portrait' => '',
            'logo' => '',
            'partnership_document' => '',
            'payment_instructions' => ['eft' => '', 'mpesa' => '', 'ecocash' => ''],
            'sales_open' => false,
            // Decisions still to confirm with WellWise (see the launch options doc).
            'reservation_hours' => 48,
            'download_link_hours' => 72,
            'download_link_uses' => 3,
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
