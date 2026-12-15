import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

/**
 * A button that opens a confirmation dialog and posts to an admin action.
 * Extra fields (a reason, a reference) go in as children; errors show under them.
 */
export function ConfirmAction({
    action,
    method = 'post',
    label,
    title,
    description,
    confirmLabel,
    destructive = false,
    variant,
    onOpen,
    children,
}: {
    action: string;
    method?: 'post' | 'patch' | 'delete';
    label: string;
    title: string;
    description: string;
    confirmLabel?: string;
    destructive?: boolean;
    variant?: 'default' | 'outline' | 'secondary' | 'destructive';
    /** Runs each time the dialog opens, e.g. to reset choices made last time. */
    onOpen?: () => void;
    children?: (errors: Record<string, string>) => ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    onOpen?.();
                }

                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button
                    variant={variant ?? (destructive ? 'outline' : 'default')}
                >
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <Form
                    action={action}
                    method={method}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>{title}</DialogTitle>
                                <DialogDescription>
                                    {description}
                                </DialogDescription>
                            </DialogHeader>
                            {children?.(errors)}
                            {Object.entries(errors)
                                .filter(([field]) =>
                                    [
                                        'order',
                                        'payment',
                                        'discount',
                                        'email',
                                        'review',
                                        'product',
                                        'event',
                                        'registration',
                                    ].includes(field),
                                )
                                .map(([field, message]) => (
                                    <InputError key={field} message={message} />
                                ))}
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant={
                                        destructive ? 'destructive' : 'default'
                                    }
                                    disabled={processing}
                                >
                                    {confirmLabel ?? label}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
