import { Link } from '@inertiajs/react';
import { Inside, Paragraphs } from '@/site/components';
import { defaultWording } from '@/site/defaults';
import type { PageKey } from '@/site/lib';

/** Shows the built-in draft wording until WellWise publishes reviewed text in the admin. */
export default function Policy({
    slug,
    body,
}: {
    slug: PageKey;
    body: string | null;
}) {
    return (
        <Inside page={slug}>
            {!body && <strong>Draft for professional review</strong>}
            <Paragraphs text={body ?? defaultWording[slug]} />
            <Link href="/contact">Contact support</Link>
        </Inside>
    );
}
