import { ClubTeaser, Inside } from '@/site/components';
import { safe, useSite } from '@/site/lib';

export default function About({ intro }: { intro: string | null }) {
    const portrait = safe(useSite().settings.portrait);

    return (
        <Inside page="about" intro={intro}>
            <h2>Health education within reach</h2>
            <p>
                Founded by Kabelo Hlopho, WellWise publishes educational
                resources and develops workshops for girls, women and families,
                starting in Lesotho and South Africa. Our vision is a world
                where every girl can ask questions about her body without shame.
            </p>
            <div className="split">
                {portrait ? (
                    <img src={portrait} alt="Kabelo Hlopho" />
                ) : (
                    <div className="placeholder">
                        Founder portrait forthcoming
                    </div>
                )}
                <div>
                    <h2>Kabelo Hlopho</h2>
                    <p>
                        Kabelo Hlopho is a pharmacist with a special interest in
                        women's health and an advocate for girls' and women's
                        health empowerment. Through WellWise, she is committed
                        to making reliable health information easy to
                        understand, available and accessible.
                    </p>
                    <p>
                        As author and entrepreneur, she brings clarity, respect
                        and care to WellWise’s educational approach.
                    </p>
                </div>
            </div>
            <ClubTeaser />
        </Inside>
    );
}
