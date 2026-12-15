import { Head } from '@inertiajs/react';
import { EventForm } from '@/components/admin/event-form';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import type { Option } from '@/types/admin';

export default function EventCreate({
    statuses,
    timezones,
}: {
    statuses: Option[];
    timezones: string[];
}) {
    return (
        <>
            <Head title="New event" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="New event"
                    description="Start as a draft; publish it when the date, venue and fee are settled."
                />
                <Card>
                    <CardContent>
                        <EventForm
                            action="/admin/events"
                            editing={false}
                            statuses={statuses}
                            timezones={timezones}
                            values={{
                                title: '',
                                slug: '',
                                summary: '',
                                description: '',
                                timezone: timezones[0],
                                starts_at: null,
                                ends_at: null,
                                registration_deadline: null,
                                is_online: false,
                                location: '',
                                capacity: null,
                                fee_zar: 0,
                                eligibility: '',
                                private_instructions: '',
                                image: null,
                                status: 'draft',
                                speakers: [],
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

EventCreate.layout = {
    breadcrumbs: [
        { title: 'Events', href: '/admin/events' },
        { title: 'New', href: '/admin/events/create' },
    ],
};
