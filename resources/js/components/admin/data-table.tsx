import { Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, Search } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { Option, Paginated, TableQuery } from '@/types/admin';

export type Column<T> = {
    key: string;
    label: string;
    sortable?: boolean;
    align?: 'left' | 'right';
    render: (row: T) => ReactNode;
};

export type Filter = { name: string; label: string; options: Option[] };

export const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

/**
 * A server-driven table: search, filters, sort and page live in the URL, so a
 * filtered list can be bookmarked or shared, and the server only sends one page.
 */
export function DataTable<T>({
    rows,
    columns,
    query,
    filters = [],
    rowHref,
    rowKey,
    searchPlaceholder = 'Search',
    empty = 'Nothing here yet.',
}: {
    rows: Paginated<T>;
    columns: Column<T>[];
    query: TableQuery;
    filters?: Filter[];
    rowHref?: (row: T) => string;
    rowKey: (row: T) => string | number;
    searchPlaceholder?: string;
    empty?: string;
}) {
    const [search, setSearch] = useState(query.search ?? '');
    const first = useRef(true);

    const visit = (changes: TableQuery) => {
        const next = Object.fromEntries(
            Object.entries({ ...query, ...changes }).filter(
                ([, value]) => value !== undefined && value !== '',
            ),
        );

        router.get(window.location.pathname, next, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = setTimeout(() => visit({ search }), 300);

        return () => clearTimeout(timer);
        // Only typing should trigger this; visit reads the latest query itself.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const sortBy = (key: string) =>
        visit({
            sort: key,
            direction:
                query.sort === key && query.direction === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center gap-2">
                <div className="relative w-full max-w-xs">
                    <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                    <Input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={searchPlaceholder}
                        aria-label={searchPlaceholder}
                        className="pl-8"
                    />
                </div>
                {filters.map((filter) => (
                    <select
                        key={filter.name}
                        aria-label={filter.label}
                        className={selectClass}
                        value={query[filter.name] ?? ''}
                        onChange={(e) =>
                            visit({ [filter.name]: e.target.value })
                        }
                    >
                        <option value="">{filter.label}: all</option>
                        {filter.options.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                ))}
            </div>

            <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                    className={cn(
                                        'px-4 py-2.5 font-medium whitespace-nowrap',
                                        column.align === 'right' &&
                                            'text-right',
                                    )}
                                    aria-sort={
                                        query.sort === column.key
                                            ? query.direction === 'asc'
                                                ? 'ascending'
                                                : 'descending'
                                            : undefined
                                    }
                                >
                                    {column.sortable ? (
                                        <button
                                            type="button"
                                            onClick={() => sortBy(column.key)}
                                            className="inline-flex items-center gap-1 hover:text-foreground"
                                        >
                                            {column.label}
                                            {query.sort !== column.key ? (
                                                <ArrowUpDown className="size-3.5 opacity-50" />
                                            ) : query.direction === 'asc' ? (
                                                <ArrowUp className="size-3.5" />
                                            ) : (
                                                <ArrowDown className="size-3.5" />
                                            )}
                                        </button>
                                    ) : (
                                        column.label
                                    )}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={columns.length}
                                    className="px-4 py-10 text-center text-muted-foreground"
                                >
                                    {empty}
                                </td>
                            </tr>
                        )}
                        {rows.data.map((row) => (
                            <tr
                                key={rowKey(row)}
                                className={cn(
                                    'border-t',
                                    rowHref &&
                                        'cursor-pointer hover:bg-muted/40',
                                )}
                                onClick={
                                    rowHref
                                        ? (e) => {
                                              if (
                                                  !(
                                                      e.target as HTMLElement
                                                  ).closest('a,button')
                                              ) {
                                                  router.visit(rowHref(row));
                                              }
                                          }
                                        : undefined
                                }
                            >
                                {columns.map((column, index) => (
                                    <td
                                        key={column.key}
                                        className={cn(
                                            'px-4 py-3 align-middle',
                                            column.align === 'right' &&
                                                'text-right tabular-nums',
                                        )}
                                    >
                                        {index === 0 && rowHref ? (
                                            <Link
                                                href={rowHref(row)}
                                                className="font-medium hover:underline"
                                            >
                                                {column.render(row)}
                                            </Link>
                                        ) : (
                                            column.render(row)
                                        )}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="flex items-center justify-between text-sm text-muted-foreground">
                <span>
                    {rows.total > 0
                        ? `${rows.from}–${rows.to} of ${rows.total}`
                        : ''}
                </span>
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!rows.prev_page_url}
                        asChild={!!rows.prev_page_url}
                    >
                        {rows.prev_page_url ? (
                            <Link href={rows.prev_page_url} preserveScroll>
                                Previous
                            </Link>
                        ) : (
                            <span>Previous</span>
                        )}
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!rows.next_page_url}
                        asChild={!!rows.next_page_url}
                    >
                        {rows.next_page_url ? (
                            <Link href={rows.next_page_url} preserveScroll>
                                Next
                            </Link>
                        ) : (
                            <span>Next</span>
                        )}
                    </Button>
                </div>
            </div>
        </div>
    );
}
