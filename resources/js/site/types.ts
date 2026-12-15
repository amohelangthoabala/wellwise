export type SiteSettings = {
    announcement?: string;
    headline?: string;
    contact_email?: string;
    whatsapp?: string;
    instagram?: string;
    facebook?: string;
    portrait?: string;
    logo?: string;
    partnership_document?: string;
    sales_open?: boolean;
};

export type Market = {
    country: string;
    countries: string[];
    currency: { code: string; symbol: string; rate: number };
};

export type SiteShared = {
    settings: SiteSettings;
    market: Market;
    cartCount: number;
};

export type Flash = { form: string | null; status: string | null };

export type Product = {
    slug: string;
    title: string;
    category: string;
    format: string | null;
    description: string | null;
    faq: string[] | null;
    price: number;
    digital: boolean;
    stock: number | null;
    available: string | null;
    released: boolean;
    images: { url: string; alt: string | null }[];
    reviews?: { body: string; display_name: string | null }[];
};

export type CartLine = { product: Product; quantity: number };

export type EventSummary = {
    slug: string;
    title: string;
    summary: string | null;
    starts_at: string | null;
    location: string | null;
    image: string | null;
    fee: number;
};

export type EventDetail = EventSummary & {
    description: string | null;
    eligibility: string | null;
    deadline: string | null;
    capacity: number | null;
    places_left: number | null;
    open: boolean;
    speakers: { name: string; role: string | null; bio: string | null }[];
};

export type Article = {
    slug: string;
    title: string;
    category: string | null;
    excerpt: string | null;
    image: string | null;
    published_at: string | null;
};

export type ArticleDetail = Article & {
    body: string;
    author: string | null;
    reviewed_at: string | null;
    references: string | null;
};
