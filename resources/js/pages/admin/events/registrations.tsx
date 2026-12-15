import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Check, Download } from 'lucide-react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import { ViewTabs } from '@/components/admin/view-tabs';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { date, money } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

export type RegistrationRow = {
    id: number;
    name: string | null;
    email: string;
    applied: string | null;
    status: string;
    statusLabel: string;
    payment: string;
    paymentLabel: string;
    assistance: string;
    assistanceLabel: string;
    balance: number | null;
    owing: boolean;
    waitlistPosition: number | null;
    attended: boolean;
    message: string | null;
};

type EventSummary = {
    id: number;
    title: string;
    startsAt: string | null;
    capacity: number | null;
    placesLeft: number | null;
    fee: number;
};

export default function Registrations({
    event,
    registrations,
    query,
    views,
}: {
    event: EventSummary;
    registrations: Paginated<RegistrationRow>;
    query: TableQuery & { view: string };
    views: (Option & { count: number | null })[];
}) {
    const columns: Column<RegistrationRow>[] = [
        ...(query.view === 'waitlisted'
            ? [
                  {
                      key: 'waitlist_position',
                      label: '#',
                      sortable: true,
                      render: (r: RegistrationRow) => r.waitlistPosition,
                  },
              ]
            : []),
        {
            key: 'name',
            label: 'Applicant',
            render: (r) => (
                <span>
                    <span className="block">{r.name || r.email}</span>
                    <span className="block text-xs font-normal text-muted-foreground">
                        {r.email}
                    </span>
                </span>
            ),
        },
        {
            key: 'created_at',
            label: 'Applied',
            sortable: true,
            render: (r) => (r.applied ? date(r.applied) : ''),
        },
        ...(event.fee > 0
            ? [
                  {
                      key: 'assistance',
                      label: 'Fee help asked',
                      render: (r: RegistrationRow) =>
                          r.assistance === 'none' ? (
                              <span className="text-muted-foreground">No</span>
                          ) : (
                              r.assistanceLabel
                          ),
                  },
                  {
                      key: 'payment',
                      label: 'Payment',
                      render: (r: RegistrationRow) =>
                          r.status !== 'approved' ? null : r.owing ? (
                              <StatusBadge
                                  status="pending"
                                  label={`Owes ${money('ZAR', r.balance ?? 0)}`}
                              />
                          ) : (
                              <StatusBadge
                                  status={r.payment}
                                  label={r.paymentLabel}
                              />
                          ),
                  },
              ]
            : []),
        ...(query.view === 'all' || query.view === 'closed'
            ? [
                  {
                      key: 'status',
                      label: 'Status',
                      render: (r: RegistrationRow) => (
                          <StatusBadge
                              status={r.status}
                              label={r.statusLabel}
                          />
                      ),
                  },
              ]
            : []),
        ...(query.view === 'approved'
            ? [
                  {
                      key: 'attended',
                      label: 'Attended',
                      align: 'right' as const,
                      render: (r: RegistrationRow) => (
                          <Button
                              size="sm"
                              variant={r.attended ? 'default' : 'outline'}
                              aria-pressed={r.attended}
                              aria-label={`${r.name || r.email} attended`}
                              onClick={() =>
                                  router.patch(
                                      `/admin/registrations/${r.id}/attended`,
                                      { attended: !r.attended },
                                      { preserveScroll: true },
                                  )
                              }
                          >
                              <Check /> {r.attended ? 'Attended' : 'Mark'}
                          </Button>
                      ),
                  },
              ]
            : []),
    ];

    return (
        <>
            <Head title={`Registrations · ${event.title}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href={`/admin/events/${event.id}/edit`}
                                aria-label="Back to the event"
                            >
                                <ArrowLeft />
                            </Link>
                        </Button>
                        <Heading
                            title={event.title}
                            description={[
                                event.startsAt
                                    ? date(event.startsAt)
                                    : 'Date not set',
                                event.capacity === null
                                    ? 'No limit on places'
                                    : `${event.placesLeft} of ${event.capacity} places left`,
                                event.fee > 0
                                    ? `Fee ${money('ZAR', event.fee)}`
                                    : 'Free',
                            ].join(' · ')}
                        />
                    </div>
                    <Button variant="outline" asChild>
                        <a href={`/admin/events/${event.id}/participants.csv`}>
                            <Download /> Participant list (CSV)
                        </a>
                    </Button>
                </div>
                <ViewTabs
                    label="Registration views"
                    views={views}
                    current={query.view}
                    href={(view) =>
                        `/admin/events/${event.id}/registrations?view=${view}`
                    }
                />
                <DataTable
                    rows={registrations}
                    columns={columns}
                    query={query}
                    rowKey={(r) => r.id}
                    rowHref={(r) => `/admin/registrations/${r.id}`}
                    searchPlaceholder="Name or email"
                    empty={
                        query.view === 'applied'
                            ? 'Nothing to review.'
                            : 'No registrations here.'
                    }
                />
            </div>
        </>
    );
}

Registrations.layout = {
    breadcrumbs: [{ title: 'Events', href: '/admin/events' }],
};
