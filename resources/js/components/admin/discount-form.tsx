import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type DiscountValues = {
    code: string;
    percent: number | null;
    starts_on: string | null;
    ends_on: string | null;
    max_uses: number | null;
    is_active: boolean;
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

/** The discount code form, shared by Create and Edit. */
export function DiscountForm({
    action,
    values,
    creating = false,
    locked = false,
}: {
    action: string;
    values: DiscountValues;
    creating?: boolean;
    /** Orders have used the code, so its name can no longer change. */
    locked?: boolean;
}) {
    const [active, setActive] = useState(values.is_active);

    return (
        <Form
            action={action}
            method={creating ? 'post' : 'put'}
            options={{ preserveScroll: true }}
            className="grid gap-6"
        >
            {({ errors, processing, isDirty }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-[1fr_10rem]">
                        <Field
                            id="code"
                            label="Code"
                            hint={
                                locked
                                    ? 'Orders have used this code, so its name stays as it is.'
                                    : 'What customers type at checkout. Letters and numbers, no spaces; capitals are added for you.'
                            }
                            error={errors.code}
                        >
                            <Input
                                id="code"
                                name="code"
                                required
                                maxLength={32}
                                readOnly={locked}
                                defaultValue={values.code}
                                placeholder="e.g. LAUNCH20"
                                className="font-mono uppercase"
                                autoFocus={creating}
                            />
                        </Field>
                        <Field
                            id="percent"
                            label="Discount (%)"
                            hint="Taken off the books, not delivery."
                            error={errors.percent}
                        >
                            <Input
                                id="percent"
                                name="percent"
                                type="number"
                                required
                                min={1}
                                max={100}
                                step={1}
                                defaultValue={values.percent ?? ''}
                            />
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            id="starts_on"
                            label="First day"
                            hint="Leave empty to start now."
                            error={errors.starts_on}
                        >
                            <Input
                                id="starts_on"
                                name="starts_on"
                                type="date"
                                defaultValue={values.starts_on ?? ''}
                            />
                        </Field>
                        <Field
                            id="ends_on"
                            label="Last day"
                            hint="Works until midnight. Empty means no end."
                            error={errors.ends_on}
                        >
                            <Input
                                id="ends_on"
                                name="ends_on"
                                type="date"
                                defaultValue={values.ends_on ?? ''}
                            />
                        </Field>
                        <Field
                            id="max_uses"
                            label="Use limit"
                            hint="Orders in total. Empty means no limit."
                            error={errors.max_uses}
                        >
                            <Input
                                id="max_uses"
                                name="max_uses"
                                type="number"
                                min={1}
                                step={1}
                                defaultValue={values.max_uses ?? ''}
                            />
                        </Field>
                    </div>
                    <div className="flex items-center gap-2">
                        <input
                            type="hidden"
                            name="is_active"
                            value={active ? '1' : '0'}
                        />
                        <Checkbox
                            id="is_active"
                            checked={active}
                            onCheckedChange={(v) => setActive(v === true)}
                        />
                        <Label htmlFor="is_active">
                            Switched on (customers can use it)
                        </Label>
                    </div>
                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {creating ? 'Create code' : 'Save'}
                        </Button>
                        {!creating && isDirty && (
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
