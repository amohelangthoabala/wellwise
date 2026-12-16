import { Form, Head, Link, router } from '@inertiajs/react';
import { Check, FileText, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { SettingsTabs } from '@/components/admin/settings-tabs';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';

type Settings = {
    sales_open: boolean;
    announcement: string;
    headline: string;
    contact_email: string;
    mail_from_address: string;
    mail_from_name: string;
    mail_reply_to: string;
    whatsapp: string;
    instagram: string;
    facebook: string;
    reservation_hours: number;
    download_link_hours: number;
    download_link_uses: number;
};

type ReadinessCheck = {
    key: string;
    label: string;
    done: boolean;
    required: boolean;
};

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

/** One card that saves its own section. */
function Section({
    section,
    title,
    description,
    children,
}: {
    section: string;
    title: string;
    description?: string;
    children: (errors: Record<string, string>) => ReactNode;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
            </CardHeader>
            <CardContent>
                <Form
                    action={`/admin/settings/${section}`}
                    method="post"
                    options={{ preserveScroll: true }}
                    className="grid gap-4"
                >
                    {({ errors, processing, isDirty }) => (
                        <>
                            {children(errors)}
                            <div className="flex items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    Save
                                </Button>
                                {isDirty && (
                                    <span className="text-sm text-muted-foreground">
                                        Unsaved changes
                                    </span>
                                )}
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

function SalesSwitch({ initial, ready }: { initial: boolean; ready: boolean }) {
    const [open, setOpen] = useState(initial);

    return (
        <div className="grid gap-1">
            <input type="hidden" name="sales_open" value={open ? '1' : '0'} />
            <div className="flex items-center gap-2">
                <Checkbox
                    id="sales_open"
                    checked={open}
                    onCheckedChange={(v) => setOpen(v === true)}
                />
                <Label htmlFor="sales_open">
                    Sales are open: customers can place orders
                </Label>
            </div>
            {!initial && open && !ready && (
                <p className="text-xs text-amber-700 dark:text-amber-400">
                    Some required items in the checklist above are still
                    missing, so saving will be refused.
                </p>
            )}
            {initial && !open && (
                <p className="text-xs text-muted-foreground">
                    Checkout will close. Orders already placed are not affected.
                </p>
            )}
        </div>
    );
}

function FileSetting({
    file,
}: {
    file: { key: string; label: string; url: string | null; pdf: boolean };
}) {
    return (
        <Form
            action="/admin/settings/files"
            method="post"
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="grid gap-2 border-t pt-4 first:border-t-0 first:pt-0"
        >
            {({ errors, processing, progress }) => (
                <>
                    <input type="hidden" name="key" value={file.key} />
                    <Label htmlFor={`file-${file.key}`}>{file.label}</Label>
                    {file.url &&
                        (file.pdf ? (
                            <a
                                href={file.url}
                                target="_blank"
                                rel="noreferrer"
                                className="flex items-center gap-2 text-sm underline-offset-4 hover:underline"
                            >
                                <FileText className="size-4" /> Current document
                            </a>
                        ) : (
                            <img
                                src={file.url}
                                alt={`Current ${file.label.toLowerCase()}`}
                                className="h-20 w-fit rounded border object-contain"
                            />
                        ))}
                    {!file.url && (
                        <p className="text-sm text-muted-foreground">
                            {file.key === 'logo'
                                ? 'Using the original WellWise logo.'
                                : 'Not uploaded. The website shows a placeholder.'}
                        </p>
                    )}
                    <div className="flex flex-wrap items-center gap-2">
                        <Input
                            id={`file-${file.key}`}
                            name="file"
                            type="file"
                            accept={
                                file.pdf
                                    ? 'application/pdf'
                                    : 'image/jpeg,image/png,image/webp'
                            }
                            className="max-w-xs"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            Upload
                        </Button>
                        {file.url && (
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={processing}
                                onClick={() =>
                                    router.post(
                                        '/admin/settings/files',
                                        { key: file.key, remove: 1 },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Remove
                            </Button>
                        )}
                    </div>
                    {progress && (
                        <progress
                            value={progress.percentage}
                            max={100}
                            className="w-full max-w-xs"
                        />
                    )}
                    <InputError message={errors.file} />
                </>
            )}
        </Form>
    );
}

export default function SettingsPage({
    settings,
    payments,
    onlinePayments,
    mailDefaults,
    files,
    readiness,
}: {
    settings: Settings;
    payments: { value: string; label: string; instructions: string }[];
    onlinePayments: boolean;
    mailDefaults: { address: string; name: string; domain: string };
    files: { key: string; label: string; url: string | null; pdf: boolean }[];
    readiness: ReadinessCheck[];
}) {
    const ready = readiness.every((c) => c.done || !c.required);

    return (
        <>
            <Head title="Settings" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Settings"
                    description="How the shop takes orders and what the website shows. Only the owner can change these."
                />
                <SettingsTabs current="general" />

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {settings.sales_open
                                ? 'The shop is open'
                                : 'The shop is closed'}
                        </CardTitle>
                        <CardDescription>
                            {settings.sales_open
                                ? 'Customers can place orders.'
                                : 'Customers can browse but not check out. To open it, these need to be in place:'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul className="grid gap-2 text-sm">
                            {readiness.map((c) => (
                                <li
                                    key={c.key}
                                    className="flex items-center gap-2"
                                >
                                    {c.done ? (
                                        <Check className="size-4 text-emerald-600" />
                                    ) : (
                                        <X className="size-4 text-amber-600" />
                                    )}
                                    <span
                                        className={
                                            c.done
                                                ? 'text-muted-foreground'
                                                : undefined
                                        }
                                    >
                                        {c.label}
                                        {!c.required &&
                                            ' (only needed for printed books)'}
                                    </span>
                                    {!c.done && c.key === 'delivery' && (
                                        <Link
                                            href="/admin/delivery"
                                            className="underline underline-offset-4"
                                        >
                                            Set up
                                        </Link>
                                    )}
                                    {!c.done && c.key === 'products' && (
                                        <Link
                                            href="/admin/products"
                                            className="underline underline-offset-4"
                                        >
                                            Products
                                        </Link>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <Section section="shop" title="Shop and banner">
                    {(errors) => (
                        <>
                            <SalesSwitch
                                initial={settings.sales_open}
                                ready={ready}
                            />
                            <InputError message={errors.sales_open} />
                            <Field
                                id="announcement"
                                label="Announcement bar"
                                hint="The strip across the top of every page. Leave empty to hide it."
                                error={errors.announcement}
                            >
                                <Input
                                    id="announcement"
                                    name="announcement"
                                    defaultValue={settings.announcement}
                                />
                            </Field>
                            <Field
                                id="headline"
                                label="Home page headline"
                                error={errors.headline}
                            >
                                <Input
                                    id="headline"
                                    name="headline"
                                    defaultValue={settings.headline}
                                />
                            </Field>
                        </>
                    )}
                </Section>

                <Section
                    section="payments"
                    title="How customers pay"
                    description="Customers see these instructions at checkout and in their order email. A method with no instructions is not offered."
                >
                    {(errors) => (
                        <>
                            <p className="rounded-md border p-3 text-sm">
                                <strong>Online payments (MoPay): </strong>
                                {onlinePayments
                                    ? 'on. Customers can pay with M-Pesa, EcoCash or card on MoPay’s page, and orders are confirmed automatically.'
                                    : 'off. Your developer turns this on with the MoPay API key.'}
                            </p>
                            {payments.map((p) => (
                                <Field
                                    key={p.value}
                                    id={`instructions-${p.value}`}
                                    label={p.label}
                                    error={errors[`instructions.${p.value}`]}
                                >
                                    <textarea
                                        id={`instructions-${p.value}`}
                                        name={`instructions[${p.value}]`}
                                        rows={3}
                                        defaultValue={p.instructions}
                                        placeholder={
                                            p.value === 'eft'
                                                ? 'Bank, account name, account number, branch code'
                                                : 'Number or merchant code to pay to, and the name it shows'
                                        }
                                        className={textareaClass}
                                    />
                                </Field>
                            ))}
                            <InputError message={errors.instructions} />
                        </>
                    )}
                </Section>

                <Section
                    section="orders"
                    title="Orders and downloads"
                    description="Unpaid orders hold their stock for this long, then expire. Orders with a payment waiting to be checked do not expire."
                >
                    {(errors) => (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field
                                id="reservation_hours"
                                label="Hold unpaid orders (hours)"
                                error={errors.reservation_hours}
                            >
                                <Input
                                    id="reservation_hours"
                                    name="reservation_hours"
                                    type="number"
                                    min={1}
                                    max={336}
                                    defaultValue={settings.reservation_hours}
                                />
                            </Field>
                            <Field
                                id="download_link_hours"
                                label="E-book link lasts (hours)"
                                error={errors.download_link_hours}
                            >
                                <Input
                                    id="download_link_hours"
                                    name="download_link_hours"
                                    type="number"
                                    min={1}
                                    max={2160}
                                    defaultValue={settings.download_link_hours}
                                />
                            </Field>
                            <Field
                                id="download_link_uses"
                                label="Downloads per link"
                                error={errors.download_link_uses}
                            >
                                <Input
                                    id="download_link_uses"
                                    name="download_link_uses"
                                    type="number"
                                    min={1}
                                    max={50}
                                    defaultValue={settings.download_link_uses}
                                />
                            </Field>
                        </div>
                    )}
                </Section>

                <Section
                    section="contact"
                    title="Contact details"
                    description="Shown in the website footer. Payment notifications and enquiries are sent to the email."
                >
                    {(errors) => (
                        <>
                            <Field
                                id="contact_email"
                                label="Email"
                                error={errors.contact_email}
                            >
                                <Input
                                    id="contact_email"
                                    name="contact_email"
                                    type="email"
                                    defaultValue={settings.contact_email}
                                />
                            </Field>
                            <Field
                                id="whatsapp"
                                label="WhatsApp number"
                                hint="With the country code. Adds a WhatsApp button to every page."
                                error={errors.whatsapp}
                            >
                                <Input
                                    id="whatsapp"
                                    name="whatsapp"
                                    type="tel"
                                    placeholder="+266 5800 0000"
                                    defaultValue={settings.whatsapp}
                                />
                            </Field>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    id="instagram"
                                    label="Instagram page"
                                    error={errors.instagram}
                                >
                                    <Input
                                        id="instagram"
                                        name="instagram"
                                        type="url"
                                        placeholder="https://instagram.com/…"
                                        defaultValue={settings.instagram}
                                    />
                                </Field>
                                <Field
                                    id="facebook"
                                    label="Facebook page"
                                    error={errors.facebook}
                                >
                                    <Input
                                        id="facebook"
                                        name="facebook"
                                        type="url"
                                        placeholder="https://facebook.com/…"
                                        defaultValue={settings.facebook}
                                    />
                                </Field>
                            </div>
                        </>
                    )}
                </Section>

                <Section
                    section="emails"
                    title="Website emails"
                    description="The address order confirmations, event emails and password resets come from, and where customers' replies go."
                >
                    {(errors) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    id="mail_from_address"
                                    label="Send from"
                                    hint={`Must end with @${mailDefaults.domain}. Empty uses ${mailDefaults.address}.`}
                                    error={errors.mail_from_address}
                                >
                                    <Input
                                        id="mail_from_address"
                                        name="mail_from_address"
                                        type="email"
                                        placeholder={`info@${mailDefaults.domain}`}
                                        defaultValue={
                                            settings.mail_from_address
                                        }
                                    />
                                </Field>
                                <Field
                                    id="mail_from_name"
                                    label="Sender name"
                                    hint={`What inboxes show as the sender. Empty uses "${mailDefaults.name}".`}
                                    error={errors.mail_from_name}
                                >
                                    <Input
                                        id="mail_from_name"
                                        name="mail_from_name"
                                        placeholder={mailDefaults.name}
                                        defaultValue={settings.mail_from_name}
                                    />
                                </Field>
                            </div>
                            <Field
                                id="mail_reply_to"
                                label="Replies go to"
                                hint="When a customer presses Reply. Use an address someone reads, such as support@. Empty sends replies to the sender address."
                                error={errors.mail_reply_to}
                            >
                                <Input
                                    id="mail_reply_to"
                                    name="mail_reply_to"
                                    type="email"
                                    placeholder={`support@${mailDefaults.domain}`}
                                    defaultValue={settings.mail_reply_to}
                                />
                            </Field>
                        </>
                    )}
                </Section>

                <Card>
                    <CardHeader>
                        <CardTitle>Pictures and documents</CardTitle>
                        <CardDescription>
                            Each one uploads on its own.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {files.map((file) => (
                            <FileSetting key={file.key} file={file} />
                        ))}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

SettingsPage.layout = {
    breadcrumbs: [{ title: 'Settings', href: '/admin/settings' }],
};
