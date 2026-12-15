/** A Laravel length-aware paginator, as returned by ->paginate()->withQueryString(). */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

/** The table state kept in the URL: search, filters and sort. */
export type TableQuery = {
    search?: string;
    sort?: string;
    direction?: 'asc' | 'desc';
    [filter: string]: string | undefined;
};

export type Tone = 'neutral' | 'info' | 'warning' | 'success' | 'danger';

export type Option = { value: string; label: string };
