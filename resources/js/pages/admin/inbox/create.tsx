import { Form, Head, Link } from '@inertiajs/react';
import {
    AttachmentsField,
    BodyField,
    CcField,
    FromField,
} from '@/components/admin/mail-fields';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function InboxCreate({
    mailboxes,
    to,
    maxAttachmentMb,
}: {
    mailboxes: string[];
    to: string;
    maxAttachmentMb: number;
}) {
    return (
        <>
            <Head title="New email" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="New email"
                    description="Starts a conversation in the inbox. Their reply comes back here."
                />
                <Card>
                    <CardContent>
                        <Form
                            action="/admin/inbox"
                            method="post"
                            className="grid gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <FromField
                                        mailboxes={mailboxes}
                                        defaultValue={mailboxes[0] ?? ''}
                                        error={errors.from}
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="to">To</Label>
                                        <Input
                                            id="to"
                                            name="to"
                                            type="email"
                                            required
                                            defaultValue={to}
                                            autoFocus={!to}
                                        />
                                        <InputError message={errors.to} />
                                    </div>
                                    <CcField error={errors.cc} />
                                    <div className="grid gap-2">
                                        <Label htmlFor="subject">Subject</Label>
                                        <Input
                                            id="subject"
                                            name="subject"
                                            required
                                            maxLength={200}
                                        />
                                        <InputError message={errors.subject} />
                                    </div>
                                    <BodyField rows={12} error={errors.body} />
                                    <AttachmentsField
                                        maxMb={maxAttachmentMb}
                                        errors={errors}
                                    />
                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing ? 'Sending…' : 'Send'}
                                        </Button>
                                        <Button variant="ghost" asChild>
                                            <Link href="/admin/inbox">
                                                Cancel
                                            </Link>
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

InboxCreate.layout = {
    breadcrumbs: [
        { title: 'Inbox', href: '/admin/inbox' },
        { title: 'New email', href: '/admin/inbox/new' },
    ],
};
