import {
    Inside,
    NewsletterSection,
    RequestForm,
    Share,
} from '@/site/components';
import { dateTime, safe, useMoney } from '@/site/lib';
import type { EventDetail } from '@/site/types';

export default function EventShow({ event }: { event: EventDetail }) {
    const money = useMoney();

    return (
        <>
            <Inside page="events" title={event.title}>
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify({
                            '@context': 'https://schema.org',
                            '@type': 'Event',
                            name: event.title,
                            startDate: event.starts_at,
                            location: event.location,
                        }).replaceAll('<', '\\u003c'),
                    }}
                />
                {safe(event.image) && (
                    <img src={event.image!} alt={event.title} />
                )}
                <p>{event.description}</p>
                <p>
                    {event.starts_at && dateTime(event.starts_at)} ·{' '}
                    {event.location} ·{' '}
                    {event.fee > 0 ? money(event.fee) : 'Free'}
                    {event.eligibility && (
                        <>
                            <br />
                            {event.eligibility}
                        </>
                    )}
                    <br />
                    {event.deadline && (
                        <>Apply by {dateTime(event.deadline)} · </>
                    )}
                    {event.capacity
                        ? `${event.places_left} of ${event.capacity} places left`
                        : 'Unlimited places'}
                </p>
                {event.speakers.map((s) => (
                    <p key={s.name}>
                        <strong>{s.name}</strong>
                        {s.role && ` · ${s.role}`}
                        {s.bio && (
                            <>
                                <br />
                                {s.bio}
                            </>
                        )}
                    </p>
                ))}
                <p>
                    We’ll confirm availability, assistance and payment
                    instructions by email. Joining details are available to
                    approved participants in My account after payment or waiver.
                </p>
                {event.open ? (
                    <RequestForm kind="application" event={event.slug} />
                ) : (
                    <p>Registration for this event has closed.</p>
                )}
                <Share />
            </Inside>
            <NewsletterSection />
        </>
    );
}
