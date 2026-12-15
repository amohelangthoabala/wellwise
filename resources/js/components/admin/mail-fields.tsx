import { Paperclip, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fileSize, textareaClass } from '@/lib/admin';

/** "From" picker; hidden when the shop writes from one address only. */
export function FromField({
    mailboxes,
    defaultValue,
    error,
}: {
    mailboxes: string[];
    defaultValue: string;
    error?: string;
}) {
    if (mailboxes.length <= 1) {
        return <input type="hidden" name="from" value={mailboxes[0] ?? ''} />;
    }

    return (
        <div className="grid gap-2">
            <Label htmlFor="from">From</Label>
            <select
                id="from"
                name="from"
                defaultValue={defaultValue}
                className={selectClass}
            >
                {mailboxes.map((m) => (
                    <option key={m}>{m}</option>
                ))}
            </select>
            <InputError message={error} />
        </div>
    );
}

/** Copy field, shown only when asked for so the form stays short. */
export function CcField({ error }: { error?: string }) {
    const [open, setOpen] = useState(Boolean(error));

    if (!open) {
        return (
            <Button
                type="button"
                variant="link"
                size="sm"
                className="h-auto justify-self-start p-0 text-muted-foreground underline underline-offset-2"
                onClick={() => setOpen(true)}
            >
                + Add Cc
            </Button>
        );
    }

    return (
        <div className="grid gap-2">
            <Label htmlFor="cc">Cc</Label>
            <Input
                id="cc"
                name="cc"
                placeholder="Other email addresses, separated by commas"
                autoFocus
            />
            <InputError message={error} />
        </div>
    );
}

export function BodyField({
    defaultValue = '',
    rows = 8,
    error,
}: {
    defaultValue?: string;
    rows?: number;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="body">Message</Label>
            <textarea
                id="body"
                name="body"
                rows={rows}
                required
                defaultValue={defaultValue}
                className={textareaClass}
            />
            <p className="text-xs text-muted-foreground">
                Leave a blank line to start a new paragraph.
            </p>
            <InputError message={error} />
        </div>
    );
}

/**
 * Files to send. The browser's own file list cannot be edited, so the chosen files are kept here
 * and copied into a hidden input before the form sends.
 */
export function AttachmentsField({
    maxMb,
    errors,
}: {
    maxMb: number;
    errors: Record<string, string>;
}) {
    const [files, setFiles] = useState<File[]>([]);
    const picker = useRef<HTMLInputElement>(null);
    const field = useRef<HTMLInputElement>(null);
    const fileError = Object.entries(errors).find(([key]) =>
        key.startsWith('attachments'),
    )?.[1];

    const sync = (next: File[]) => {
        setFiles(next);

        if (field.current) {
            const list = new DataTransfer();
            next.forEach((f) => list.items.add(f));
            field.current.files = list.files;
        }
    };

    return (
        <div className="grid gap-2">
            <input
                ref={field}
                type="file"
                name="attachments[]"
                multiple
                hidden
                tabIndex={-1}
                aria-hidden
            />
            <input
                ref={picker}
                type="file"
                multiple
                hidden
                onChange={(e) => {
                    sync([...files, ...Array.from(e.target.files ?? [])]);
                    e.target.value = '';
                }}
            />
            {files.length > 0 && (
                <ul className="grid gap-1 text-sm">
                    {files.map((f, i) => (
                        <li
                            key={`${f.name}-${i}`}
                            className="flex items-center gap-2"
                        >
                            <Paperclip className="size-3.5 text-muted-foreground" />
                            <span className="truncate">{f.name}</span>
                            <span
                                className={
                                    f.size > maxMb * 1048576
                                        ? 'text-xs text-red-600'
                                        : 'text-xs text-muted-foreground'
                                }
                            >
                                {fileSize(f.size)}
                                {f.size > maxMb * 1048576 && ' — too large'}
                            </span>
                            <Button
                                type="button"
                                size="icon"
                                variant="ghost"
                                className="size-6"
                                aria-label={`Remove ${f.name}`}
                                onClick={() =>
                                    sync(files.filter((_, j) => j !== i))
                                }
                            >
                                <X className="size-3.5" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="justify-self-start"
                onClick={() => picker.current?.click()}
            >
                <Paperclip />
                Attach files
            </Button>
            <p className="text-xs text-muted-foreground">
                Up to 10 files, {maxMb} MB each.
            </p>
            <InputError message={fileError} />
        </div>
    );
}
