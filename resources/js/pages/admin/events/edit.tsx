import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Users } from 'lucide-react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import type { EventValues } from '@/components/admin/event-form';
import { EventForm } from '@/components/admin/event-form';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { Option } from '@/types/admin';

type EditableEvent = EventValues & {
    id: number;
    url: string;
    registrations: number;
};

export default function EventEdit({
    event,
    statuses,
    timezones,
}: {
    event: EditableEvent;
    statuses: Option[];
    timezones: string[];
}) {
    const statusLabel =
        statuses.find((s) => s.value === event.status)?.label ?? event.status;

    return (
        <>
            <Head title={event.title} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href="/admin/events" aria-label="Back to events">
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <h1 className="text-xl font-semibold">{event.title}</h1>
                    <StatusBadge status={event.status} label={statusLabel} />
                </div>
                <div className="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
                    <Card>
                        <CardContent>
                            {/* Keyed so the form's local state resets after each save. */}
                            <EventForm
                                key={JSON.stringify(event)}
                                action={`/admin/events/${event.id}`}
                                editing
                                values={event}
                                statuses={statuses}
                                timezones={timezones}
                            />
                        </CardContent>
                    </Card>
                    <div className="grid gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>Registrations</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                <p className="text-sm text-muted-foreground">
                                    {event.registrations === 0
                                        ? 'Nobody has applied yet.'
                                        : `${event.registrations} ${event.registrations === 1 ? 'person has' : 'people have'} applied.`}
                                </p>
                                <Button asChild>
                                    <Link
                                        href={`/admin/events/${event.id}/registrations`}
                                    >
                                        <Users /> Review registrations
                                    </Link>
                                </Button>
                                {event.status === 'published' && (
                                    <Button variant="outline" asChild>
                                        <a
                                            href={event.url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ExternalLink /> View on website
                                        </a>
                                    </Button>
                                )}
                            </CardContent>
                        </Card>
                        {event.registrations === 0 && (
                            <ConfirmAction
                                action={`/admin/events/${event.id}`}
                                method="delete"
                                label="Delete event"
                                title={`Delete ${event.title}?`}
                                description="This removes the event for good. It cannot be undone."
                                destructive
                                variant="outline"
                            />
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

EventEdit.layout = {
    breadcrumbs: [{ title: 'Events', href: '/admin/events' }],
};
