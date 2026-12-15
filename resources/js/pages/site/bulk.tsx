import { Inside, RequestForm } from '@/site/components';

export default function Bulk({ intro }: { intro: string | null }) {
    return (
        <Inside page="bulk" intro={intro}>
            <p>
                Request a tailored quotation for school book orders,
                institutional procurement, sponsored book distribution,
                co-branded resources, menstrual health workshops or community
                outreach.
            </p>
            <RequestForm kind="bulk" />
        </Inside>
    );
}
