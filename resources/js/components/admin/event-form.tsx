import { Form } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';
import type { Option } from '@/types/admin';

type Speaker = { name: string; role: string | null; bio: string | null };

export type EventValues = {
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    timezone: string;
    starts_at: string | null;
    ends_at: string | null;
    registration_deadline: string | null;
    is_online: boolean;
    location: string | null;
    capacity: number | null;
    fee_zar: string | number;
    eligibility: string | null;
    private_instructions: string | null;
    image: string | null;
    status: string;
    speakers: Speaker[];
};

const slugify = (text: string) =>
    text
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[^\w\s-]/g, '')
        .trim()
        .replace(/[\s_-]+/g, '-');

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

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <fieldset className="grid gap-4 border-t pt-6 first:border-t-0 first:pt-0">
            <legend className="sr-only">{title}</legend>
            <h2 aria-hidden className="font-medium">
                {title}
            </h2>
            {children}
        </fieldset>
    );
}

/** The event details form, shared by Create and Edit. Files need a POST, so edits spoof PUT. */
export function EventForm({
    action,
    editing,
    values,
    statuses,
    timezones,
}: {
    action: string;
    editing: boolean;
    values: EventValues;
    statuses: Option[];
    timezones: string[];
}) {
    const [slug, setSlug] = useState(values.slug);
    const [slugEdited, setSlugEdited] = useState(editing);
    const [online, setOnline] = useState(values.is_online);
    const [removeImage, setRemoveImage] = useState(false);
    const [status, setStatus] = useState(values.status);
    const [speakers, setSpeakers] = useState<Speaker[]>(values.speakers);

    return (
        <Form
            action={action}
            method="post"
            options={{ preserveScroll: true }}
            className="space-y-6"
            onSuccess={() => setRemoveImage(false)}
            resetOnSuccess={['image']}
        >
            {({ errors, processing, isDirty, progress }) => (
                <>
                    {editing && (
                        <input type="hidden" name="_method" value="put" />
                    )}
                    <Section title="About the event">
                        <Field id="title" label="Title" error={errors.title}>
                            <Input
                                id="title"
                                name="title"
                                defaultValue={values.title}
                                required
                                onChange={(e) =>
                                    !slugEdited &&
                                    setSlug(slugify(e.target.value))
                                }
                            />
                        </Field>
                        <Field
                            id="slug"
                            label="Web address"
                            hint={`wellwise…/events/${slug || '…'}${editing ? ' · changing it breaks links already shared' : ''}`}
                            error={errors.slug}
                        >
                            <Input
                                id="slug"
                                name="slug"
                                value={slug}
                                required
                                onChange={(e) => {
                                    setSlugEdited(true);
                                    setSlug(e.target.value);
                                }}
                            />
                        </Field>
                        <Field
                            id="summary"
                            label="Summary"
                            hint="One or two sentences for the events list."
                            error={errors.summary}
                        >
                            <textarea
                                id="summary"
                                name="summary"
                                rows={2}
                                defaultValue={values.summary ?? ''}
                                className={textareaClass}
                            />
                        </Field>
                        <Field
                            id="description"
                            label="Full description"
                            error={errors.description}
                        >
                            <textarea
                                id="description"
                                name="description"
                                rows={6}
                                defaultValue={values.description ?? ''}
                                className={textareaClass}
                            />
                        </Field>
                        <Field
                            id="eligibility"
                            label="Who can apply"
                            hint="For example: girls aged 10 to 14, with a parent or guardian’s consent."
                            error={errors.eligibility}
                        >
                            <textarea
                                id="eligibility"
                                name="eligibility"
                                rows={2}
                                defaultValue={values.eligibility ?? ''}
                                className={textareaClass}
                            />
                        </Field>
                        <Field
                            id="image"
                            label="Picture"
                            hint="JPG, PNG or WebP up to 4 MB."
                            error={errors.image}
                        >
                            {values.image && !removeImage && (
                                <div className="flex items-center gap-3">
                                    <img
                                        src={values.image}
                                        alt=""
                                        className="h-20 rounded object-cover"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setRemoveImage(true)}
                                    >
                                        Remove
                                    </Button>
                                </div>
                            )}
                            <input
                                type="hidden"
                                name="remove_image"
                                value={removeImage ? '1' : '0'}
                            />
                            <Input
                                id="image"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                            />
                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max={100}
                                    className="w-full"
                                />
                            )}
                        </Field>
                    </Section>

                    <Section title="When and where">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                id="starts_at"
                                label="Starts"
                                error={errors.starts_at}
                            >
                                <Input
                                    id="starts_at"
                                    name="starts_at"
                                    type="datetime-local"
                                    defaultValue={values.starts_at ?? ''}
                                />
                            </Field>
                            <Field
                                id="ends_at"
                                label="Ends"
                                error={errors.ends_at}
                            >
                                <Input
                                    id="ends_at"
                                    name="ends_at"
                                    type="datetime-local"
                                    defaultValue={values.ends_at ?? ''}
                                />
                            </Field>
                            <Field
                                id="timezone"
                                label="Times are in"
                                error={errors.timezone}
                            >
                                <select
                                    id="timezone"
                                    name="timezone"
                                    defaultValue={values.timezone}
                                    className={selectClass}
                                >
                                    {timezones.map((tz) => (
                                        <option key={tz} value={tz}>
                                            {tz.replace('Africa/', '')} time
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                        <div className="flex items-center gap-2">
                            <input
                                type="hidden"
                                name="is_online"
                                value={online ? '1' : '0'}
                            />
                            <Checkbox
                                id="is_online"
                                checked={online}
                                onCheckedChange={(v) => setOnline(v === true)}
                            />
                            <Label htmlFor="is_online">
                                Online event (no venue)
                            </Label>
                        </div>
                        {!online && (
                            <Field
                                id="location"
                                label="Venue"
                                error={errors.location}
                            >
                                <Input
                                    id="location"
                                    name="location"
                                    defaultValue={values.location ?? ''}
                                />
                            </Field>
                        )}
                        <Field
                            id="private_instructions"
                            label="Joining details"
                            hint="The meeting link or exact venue directions. Only sent to confirmed participants, never shown on the website."
                            error={errors.private_instructions}
                        >
                            <textarea
                                id="private_instructions"
                                name="private_instructions"
                                rows={3}
                                defaultValue={values.private_instructions ?? ''}
                                className={textareaClass}
                            />
                        </Field>
                    </Section>

                    <Section title="Places and fee">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field
                                id="capacity"
                                label="Places"
                                hint="Leave empty for no limit. When full, new applicants join the waitlist."
                                error={errors.capacity}
                            >
                                <Input
                                    id="capacity"
                                    name="capacity"
                                    type="number"
                                    min={1}
                                    defaultValue={values.capacity ?? ''}
                                />
                            </Field>
                            <Field
                                id="fee_zar"
                                label="Fee (ZAR)"
                                hint="0 for a free event."
                                error={errors.fee_zar}
                            >
                                <Input
                                    id="fee_zar"
                                    name="fee_zar"
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    required
                                    defaultValue={values.fee_zar}
                                />
                            </Field>
                            <Field
                                id="registration_deadline"
                                label="Applications close"
                                hint="Empty: when the event starts."
                                error={errors.registration_deadline}
                            >
                                <Input
                                    id="registration_deadline"
                                    name="registration_deadline"
                                    type="datetime-local"
                                    defaultValue={
                                        values.registration_deadline ?? ''
                                    }
                                />
                            </Field>
                        </div>
                    </Section>

                    <Section title="Speakers">
                        {speakers.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No speakers listed.
                            </p>
                        )}
                        {speakers.map((speaker, i) => (
                            <div
                                key={i}
                                className="grid gap-2 rounded-lg border p-3"
                            >
                                <div className="flex gap-2">
                                    <Input
                                        aria-label={`Speaker ${i + 1} name`}
                                        name={`speakers[${i}][name]`}
                                        placeholder="Name"
                                        defaultValue={speaker.name}
                                    />
                                    <Input
                                        aria-label={`Speaker ${i + 1} role`}
                                        name={`speakers[${i}][role]`}
                                        placeholder="Role, e.g. Nurse educator"
                                        defaultValue={speaker.role ?? ''}
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Remove speaker ${i + 1}`}
                                        onClick={() =>
                                            setSpeakers(
                                                speakers.filter(
                                                    (_, j) => j !== i,
                                                ),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                                <textarea
                                    aria-label={`Speaker ${i + 1} bio`}
                                    name={`speakers[${i}][bio]`}
                                    rows={2}
                                    placeholder="Short bio (optional)"
                                    defaultValue={speaker.bio ?? ''}
                                    className={textareaClass}
                                />
                                <InputError
                                    message={errors[`speakers.${i}.name`]}
                                />
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                setSpeakers([
                                    ...speakers,
                                    { name: '', role: '', bio: '' },
                                ])
                            }
                        >
                            <Plus /> Add a speaker
                        </Button>
                    </Section>

                    <Section title="Publishing">
                        <Field
                            id="status"
                            label="Status"
                            hint={
                                status === 'cancelled' &&
                                values.status !== 'cancelled'
                                    ? 'Saving will cancel every open registration and email those people.'
                                    : 'Only published events show on the website.'
                            }
                            error={errors.status}
                        >
                            <select
                                id="status"
                                name="status"
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className={selectClass}
                            >
                                {statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </Section>

                    <div className="flex items-center gap-3">
                        <Button
                            type="submit"
                            disabled={processing}
                            variant={
                                status === 'cancelled' &&
                                values.status !== 'cancelled'
                                    ? 'destructive'
                                    : 'default'
                            }
                        >
                            {editing ? 'Save event' : 'Create event'}
                        </Button>
                        {editing && isDirty && (
                            <span className="text-sm text-muted-foreground">
                                Unsaved changes
                            </span>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
