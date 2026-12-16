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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Role = { value: string; label: string; description: string };
type Member = {
    id: number;
    name: string;
    email: string;
    role: string;
    joined: boolean;
    twoFactor: boolean;
    isYou: boolean;
};

function RoleField({
    id,
    roles,
    value,
    error,
}: {
    id: string;
    roles: Role[];
    value?: string;
    error?: string;
}) {
    const [role, setRole] = useState(value ?? 'orders');

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>Role</Label>
            <select
                id={id}
                name="role"
                value={role}
                onChange={(e) => setRole(e.target.value)}
                className={selectClass}
            >
                {roles.map((r) => (
                    <option key={r.value} value={r.value}>
                        {r.label}
                    </option>
                ))}
            </select>
            <p className="text-xs text-muted-foreground">
                {roles.find((r) => r.value === role)?.description}
            </p>
            <InputError message={error} />
        </div>
    );
}

function MemberCard({ member, roles }: { member: Member; roles: Role[] }) {
    return (
        <Card>
            <CardHeader className="flex-row flex-wrap items-center gap-2">
                <CardTitle>{member.name}</CardTitle>
                {member.isYou && (
                    <StatusBadge status="you" label="You" tone="info" />
                )}
                {member.joined ? (
                    !member.twoFactor && (
                        <StatusBadge
                            status="no-2fa"
                            label="Two-factor off"
                            tone="warning"
                        />
                    )
                ) : (
                    <StatusBadge
                        status="invited"
                        label="Invite not accepted yet"
                        tone="neutral"
                    />
                )}
                <CardDescription className="w-full">
                    {member.email}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {member.isYou ? (
                    <p className="text-sm text-muted-foreground">
                        {roles.find((r) => r.value === member.role)?.label}.
                        Another owner would need to change your own access.
                    </p>
                ) : (
                    <Form
                        action={`/admin/staff/${member.id}`}
                        method="put"
                        options={{ preserveScroll: true }}
                        className="grid gap-4"
                    >
                        {({ errors, processing, isDirty }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid content-start gap-2">
                                        <Label htmlFor={`name-${member.id}`}>
                                            Name
                                        </Label>
                                        <Input
                                            id={`name-${member.id}`}
                                            name="name"
                                            required
                                            defaultValue={member.name}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <RoleField
                                        id={`role-${member.id}`}
                                        roles={roles}
                                        value={member.role}
                                        error={errors.role}
                                    />
                                </div>
                                <InputError message={errors.staff} />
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
                )}
                {!member.isYou && (
                    <div className="flex flex-wrap gap-2 border-t pt-4">
                        {!member.joined && (
                            <ConfirmAction
                                action={`/admin/staff/${member.id}/invite`}
                                label="Send the invite again"
                                variant="outline"
                                title={`Send ${member.name} a new invite?`}
                                description={`A new link to set their password goes to ${member.email}. It works once, for 7 days.`}
                                confirmLabel="Send invite"
                            />
                        )}
                        <ConfirmAction
                            action={`/admin/staff/${member.id}`}
                            method="delete"
                            label="Remove access"
                            destructive
                            title={`Remove ${member.name}'s access?`}
                            description="They are signed out and can no longer open the admin. Their name stays on the orders and emails they handled, and you can add them back later."
                            confirmLabel="Remove access"
                        />
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export default function Staff({
    staff,
    roles,
}: {
    staff: Member[];
    roles: Role[];
}) {
    const [adding, setAdding] = useState(false);

    return (
        <>
            <Head title="Staff" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Settings"
                    description="How the shop takes orders and what the website shows. Only the owner can change these."
                />
                <SettingsTabs current="staff" />
                <p className="text-sm text-muted-foreground">
                    Everyone who can sign in to the admin. New people get an
                    email with a link to choose their own password, so nobody
                    shares one. Give each person only the role they need.
                </p>

                {staff.map((m) => (
                    <MemberCard
                        key={`${m.id}-${m.role}-${m.name}`}
                        member={m}
                        roles={roles}
                    />
                ))}

                {adding ? (
                    <Card>
                        <CardHeader>
                            <CardTitle>Add someone</CardTitle>
                            <CardDescription>
                                They get an email from the website with a link
                                to set their password.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Form
                                action="/admin/staff"
                                method="post"
                                options={{ preserveScroll: true }}
                                onSuccess={() => setAdding(false)}
                                className="grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div className="grid content-start gap-2">
                                                <Label htmlFor="name-new">
                                                    Name
                                                </Label>
                                                <Input
                                                    id="name-new"
                                                    name="name"
                                                    required
                                                    placeholder="e.g. Kabelo"
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <div className="grid content-start gap-2">
                                                <Label htmlFor="email-new">
                                                    Email
                                                </Label>
                                                <Input
                                                    id="email-new"
                                                    name="email"
                                                    type="email"
                                                    required
                                                    placeholder="kabelo@wellwisegirlsclub.com"
                                                />
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>
                                        </div>
                                        <RoleField
                                            id="role-new"
                                            roles={roles}
                                            error={errors.role}
                                        />
                                        <div className="flex gap-2">
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Send invite
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                onClick={() => setAdding(false)}
                                            >
                                                Cancel
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                ) : (
                    <div>
                        <Button
                            variant="outline"
                            onClick={() => setAdding(true)}
                        >
                            <Plus /> Add someone
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

Staff.layout = {
    breadcrumbs: [{ title: 'Staff', href: '/admin/staff' }],
};
