<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * Example articles for trying the Learn pages locally. Not run on the live site:
 * the real articles are written and reviewed by WellWise in the admin.
 */
class SampleArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            [
                'slug' => 'your-first-period',
                'title' => 'Your first period: what to expect',
                'category' => 'Periods',
                'excerpt' => 'A calm, practical guide for girls and the adults supporting them.',
                'image' => null,
                'body' => <<<'TEXT'
                    Most girls get their first period between the ages of 10 and 15. Some start a little earlier or later, and that is usually normal too. The body often gives signs a year or two before: breasts begin to develop, hair grows under the arms, and you may notice a clear or white discharge in your underwear.

                    A first period is often light. It may look brown rather than red, and it can last anywhere from two to seven days. In the first year or two, periods are often irregular: you might have one, then nothing for a couple of months. This settles with time.

                    Keep a pad in your school bag so you feel prepared. If you are unsure how to use one, ask a trusted adult, a teacher or the school nurse. There is nothing embarrassing about asking.

                    Talk to a health worker if:
                    you have not had a period by the age of 15,
                    your periods are so heavy you soak a pad every hour,
                    or the pain stops you going to school.
                    TEXT,
                'references' => "World Health Organization. Menstrual health and hygiene.\nUNICEF. Guidance on menstrual health and hygiene, 2019.",
                'days_ago' => 3,
            ],
            [
                'slug' => 'talking-to-your-daughter-about-periods',
                'title' => 'Talking to your daughter about periods',
                'category' => 'Parents',
                'excerpt' => 'Start early, keep it simple, and let her know she can always come back with questions.',
                'image' => '/images/together.svg',
                'body' => <<<'TEXT'
                    Many parents worry about saying the wrong thing, so they say nothing. But girls who know what to expect before their first period feel far less frightened when it comes.

                    Start the conversation early, around the age of eight or nine, and keep it short. One honest talk is good; many small talks are better. Use the correct words and answer questions plainly.

                    Show her the products you have at home and how they work. Put a small kit together for her school bag: two pads, clean underwear and a small bag to carry used items.

                    Most of all, let her know she can come back to you with any question, at any time.
                    TEXT,
                'references' => 'UNICEF. Guidance on menstrual health and hygiene, 2019.',
                'days_ago' => 10,
            ],
            [
                'slug' => 'period-pain-what-helps',
                'title' => 'Period pain: what helps, and when to get checked',
                'category' => 'Periods',
                'excerpt' => 'Cramps are common. Pain that stops you living your life is not something to put up with.',
                'image' => null,
                'body' => <<<'TEXT'
                    Cramps in the lower belly, back or thighs are common in the first day or two of a period. They happen as the womb tightens to shed its lining.

                    Simple things help many people: a warm water bottle on the belly, a gentle walk, drinking water and resting when you can. Pain medicine from a pharmacy can also help; ask the pharmacist which is right for you and follow the dose on the packet.

                    See a nurse or doctor if the pain is getting worse over time, if it stops you going to school or work, or if you also have pain during sex, heavy bleeding or bleeding between periods. These can be signs of a condition that can be treated.
                    TEXT,
                'references' => "World Health Organization. Endometriosis fact sheet.\nNHS. Period pain.",
                'days_ago' => 21,
            ],
        ];

        foreach ($articles as $article) {
            $daysAgo = $article['days_ago'];
            unset($article['days_ago']);

            Post::query()->updateOrCreate(['slug' => $article['slug']], [
                ...$article,
                'author' => 'Sample author',
                'reviewed_by' => 'Sample reviewer',
                'reviewed_at' => now()->subDays($daysAgo + 2),
                'status' => ContentStatus::Published,
                'published_at' => now()->subDays($daysAgo),
            ]);
        }
    }
}
