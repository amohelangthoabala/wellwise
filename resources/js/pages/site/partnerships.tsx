import { Link } from '@inertiajs/react';
import { Inside, RequestForm } from '@/site/components';
import { safe, useSite } from '@/site/lib';

export default function Partnerships({ intro }: { intro: string | null }) {
    const document = safe(useSite().settings.partnership_document);

    return (
        <Inside page="partnerships" intro={intro}>
            <p>
                We welcome partnership enquiries from organisations worldwide.
                Tell us about the communities you serve and how we could work
                together to bring health education to girls and women.
            </p>
            <Link className="btn" href="/bulk">
                School and bulk orders
            </Link>
            <h3>Plan a collaboration</h3>
            <p>
                We welcome proposals for educational publishing, sponsored
                content, menstrual hygiene, digital health, puberty and body
                confidence, research, corporate social investment, international
                development, community outreach and event sponsorship.
            </p>
            {document && <a href={document}>Partnership document</a>}
            <RequestForm kind="partnership" />
        </Inside>
    );
}
