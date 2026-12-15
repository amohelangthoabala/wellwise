import { Link } from '@inertiajs/react';
import { Inside, RequestForm } from '@/site/components';
import { useMoney } from '@/site/lib';

export default function GirlsClub({
    intro,
    fellowshipFee,
}: {
    intro: string | null;
    fellowshipFee: number;
}) {
    const money = useMoney();

    return (
        <Inside page="girls-club" intro={intro}>
            <h2>Educating, equipping and empowering girls</h2>
            <p>
                WellWise Girls Club connects school outreach and community
                workshops with mentorship in menstrual health, confidence,
                leadership and personal development.
            </p>
            <h3>Fellowships and the Girls Club Summit</h3>
            <p>
                Explore virtual and in-person opportunities. Fellowship
                participation is {money(fellowshipFee)} with full or partial
                need-based assistance available by application.
            </p>
            <div className="actions">
                <Link className="btn" href="/events">
                    Find a programme
                </Link>
                <Link href="/partnerships">Sponsor a programme</Link>
            </div>
            <h3>Volunteer with us</h3>
            <RequestForm kind="volunteer" />
        </Inside>
    );
}
