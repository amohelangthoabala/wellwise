import { Inside, RequestForm } from '@/site/components';

export default function Contact({ intro }: { intro: string | null }) {
    return (
        <Inside page="contact" intro={intro}>
            <p>
                For customer support, delivery questions or privacy requests,
                contact WellWise.
            </p>
            <RequestForm kind="contact" />
        </Inside>
    );
}
