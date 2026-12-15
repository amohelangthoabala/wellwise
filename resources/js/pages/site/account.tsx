import { Inside } from '@/site/components';

/** Customer sign-in by secure email link, order history and the e-book library come in the accounts phase. */
export default function Account() {
    return (
        <Inside page="account">
            <form onSubmit={(e) => e.preventDefault()}>
                <p>
                    Sign in with the email you used for your order or event
                    registration. We’ll send you a secure sign-in link.
                </p>
                <label>
                    Email
                    <input type="email" name="email" required disabled />
                </label>
                <button disabled>Email me a sign-in link</button>
                <p>Account sign-in opens when online ordering opens.</p>
            </form>
        </Inside>
    );
}
