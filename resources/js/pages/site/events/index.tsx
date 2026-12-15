import { EventListing, Inside, NewsletterSection } from '@/site/components';
import type { EventSummary } from '@/site/types';

export default function EventsIndex({ events }: { events: EventSummary[] }) {
    return (
        <>
            <Inside page="events">
                <EventListing events={events} />
            </Inside>
            <NewsletterSection />
        </>
    );
}
