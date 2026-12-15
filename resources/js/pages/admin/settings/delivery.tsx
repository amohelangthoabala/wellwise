import { Form, Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import { selectClass } from '@/components/admin/data-table';
import { SettingsTabs } from '@/components/admin/settings-tabs';
import { StatusBadge } from '@/components/admin/status-badge';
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
import { money, textareaClass } from '@/lib/admin';

type Method = {
    id: number;
    label: string;
    country: string;
    rate_zar: string | null;
    requires_address: boolean;
    instructions: string | null;
    is_active: boolean;
    sort: number;
    used: boolean;
};

/** A checkbox that posts 1 or 0, since unticked boxes send nothing. */
function Toggle({
    name,
    label,
    initial,
    id,
}: {
    name: string;
    label: string;
    initial: boolean;
    id: string;
}) {
    const [on, setOn] = useState(initial);

    return (
        <div className="flex items-center gap-2">
            <input type="hidden" name={name} value={on ? '1' : '0'} />
            <Checkbox
                id={id}
                checked={on}
                onCheckedChange={(v) => setOn(v === true)}
            />
            <Label htmlFor={id}>{label}</Label>
        </div>
    );
}

function MethodForm({
    method,
    countries,
    onDone,
}: {
    method: Method | null;
    countries: string[];
    onDone?: () => void;
}) {
    const id = method ? String(method.id) : 'new';

    return (
        <Form
            action={method ? `/admin/delivery/${method.id}` : '/admin/delivery'}
            method={method ? 'put' : 'post'}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="grid gap-4"
        >
            {({ errors, processing, isDirty }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-[1fr_12rem_9rem]">
                        <div className="grid gap-2">
                            <Label htmlFor={`label-${id}`}>Name</Label>
                            <Input
                                id={`label-${id}`}
                                name="label"
                                required
                                defaultValue={method?.label}
                                placeholder="e.g. Maseru collection"
                            />
                            <InputError message={errors.label} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={`country-${id}`}>
                                Offered to customers in
                            </Label>
                            <select
                                id={`country-${id}`}
                                name="country"
                                defaultValue={method?.country ?? countries[0]}
                                className={selectClass}
                            >
                                {countries.map((c) => (
                                    <option key={c}>{c}</option>
                                ))}
                            </select>
                            <InputError message={errors.country} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={`rate-${id}`}>Rate (ZAR)</Label>
                            <Input
                                id={`rate-${id}`}
                                name="rate_zar"
                                type="number"
                                min={0}
                                step="0.01"
                                defaultValue={method?.rate_zar ?? ''}
                                placeholder="0 = free"
                            />
                            <InputError message={errors.rate_zar} />
                        </div>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`instructions-${id}`}>
                            Note for customers
                        </Label>
                        <textarea
                            id={`instructions-${id}`}
                            name="instructions"
                            rows={2}
                            defaultValue={method?.instructions ?? ''}
                            placeholder="e.g. Collect from our Maseru office, Monday to Friday 9:00–16:00."
                            className={textareaClass}
                        />
                        <InputError message={errors.instructions} />
                    </div>
                    <div className="flex flex-wrap gap-6">
                        <Toggle
                            id={`address-${id}`}
                            name="requires_address"
                            label="Ask for a delivery address"
                            initial={method?.requires_address ?? true}
                        />
                        <Toggle
                            id={`active-${id}`}
                            name="is_active"
                            label="Offer at checkout"
                            initial={method?.is_active ?? false}
                        />
                    </div>
                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {method ? 'Save' : 'Add method'}
                        </Button>
                        {method && isDirty && (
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

export default function Delivery({
    methods,
    countries,
}: {
    methods: Method[];
    countries: string[];
}) {
    const [adding, setAdding] = useState(false);

    return (
        <>
            <Head title="Delivery" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Settings"
                    description="How the shop takes orders and what the website shows. Only the owner can change these."
                />
                <SettingsTabs current="delivery" />
                <p className="text-sm text-muted-foreground">
                    Customers choose one of these at checkout for printed books.
                    Each is shown only to customers shopping from its country,
                    and only once it has a rate and is switched on. E-books need
                    no delivery.
                </p>

                {methods.map((m) => (
                    <Card key={`${m.id}-${JSON.stringify(m)}`}>
                        <CardHeader className="flex-row flex-wrap items-center gap-2">
                            <CardTitle>{m.label}</CardTitle>
                            <StatusBadge
                                status={
                                    m.is_active && m.rate_zar !== null
                                        ? 'published'
                                        : 'draft'
                                }
                                label={
                                    m.is_active && m.rate_zar !== null
                                        ? `On · ${Number(m.rate_zar) === 0 ? 'Free' : money('ZAR', Number(m.rate_zar))}`
                                        : 'Off'
                                }
                            />
                            <CardDescription className="w-full">
                                {m.country}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <MethodForm method={m} countries={countries} />
                            {!m.used && (
                                <div className="border-t pt-4">
                                    <ConfirmAction
                                        action={`/admin/delivery/${m.id}`}
                                        method="delete"
                                        label="Delete"
                                        variant="outline"
                                        destructive
                                        title={`Delete ${m.label}?`}
                                        description="It has never been used for an order, so it can be removed for good."
                                    />
                                </div>
                            )}
                        </CardContent>
                    </Card>
                ))}

                {adding ? (
                    <Card>
                        <CardHeader>
                            <CardTitle>New delivery method</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <MethodForm
                                method={null}
                                countries={countries}
                                onDone={() => setAdding(false)}
                            />
                        </CardContent>
                    </Card>
                ) : (
                    <div>
                        <Button
                            variant="outline"
                            onClick={() => setAdding(true)}
                        >
                            <Plus /> Add a delivery method
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

Delivery.layout = {
    breadcrumbs: [{ title: 'Settings', href: '/admin/settings' }],
};
