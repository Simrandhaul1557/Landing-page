export type AiStatus = {
    driver: string;
    available: boolean;
    model: string | null;
};

export type Source = {
    id: number;
    kind: string;
    label: string;
    url: string | null;
    status: 'pending' | 'ok' | 'blocked' | 'failed' | 'needs_input';
    http_status: number | null;
    error: string | null;
    chars: number;
    preview: string;
    injection_flags: { match: string; snippet: string }[];
    fetched_at: string | null;
    meta: {
        pages: number | null;
        query: string | null;
        results: { title: string; url: string; snippet: string }[];
    };
};

export type FactItem = {
    id: number;
    value: string;
    quote: string | null;
    origin: 'source' | 'user';
    confidence: number;
    status: 'proposed' | 'chosen' | 'rejected';
    source: { id: number; label: string; kind: string; url: string | null } | null;
};

export type Question = {
    id: number;
    field: string;
    prompt: string;
    reason: string | null;
    options: string[];
    answer: string | null;
    status: 'open' | 'answered' | 'dismissed';
};

export type Section = {
    id: number;
    key: string;
    type: 'hero' | 'about' | 'services' | 'pricing' | 'gallery' | 'hours' | 'contact' | 'footer';
    position: number;
    heading: string | null;
    subheading: string | null;
    body: string | null;
    items: Record<string, string>[];
    status: 'ready' | 'needs_input';
    flags: {
        missing?: string[];
        unverified?: { type: string; value: string }[];
        new?: boolean;
    };
    updated_at: string | null;
};

export type Site = {
    id: number;
    business_id: number;
    business_name: string;
    slug: string;
    status: 'draft' | 'published';
    mode: 'ai' | 'offline';
    theme: { palette: string; font: 'serif' | 'sans' };
    themes: Record<string, { name: string; accent: string; paper: string; ink: string }>;
    published_at: string | null;
    public_path: string;
    preview_path: string;
    last_error: string | null;
    warnings: string[];
    missing_fields: string[];
    sections: Section[];
    open_questions: { id: number; field: string; prompt: string; options: string[] | null }[];
    hidden_sections: number;
};

export type Business = {
    id: number;
    name: string;
    city: string | null;
    website: string | null;
    status: string;
    created_at: string | null;
    site: {
        id: number;
        slug: string;
        status: string;
        mode: string;
        public_path: string;
        published_at: string | null;
    } | null;
    open_questions: number;
    facts: number;
};

export type Bundle = {
    business: {
        id: number;
        name: string;
        city: string | null;
        website: string | null;
        google_url: string | null;
        socials: string[];
        status: string;
    };
    sources: Source[];
    files: { id: number; name: string; mime: string; size: number; is_image: boolean; url: string }[];
    photos: { id: number; name: string; url: string }[];
    facts: Record<string, FactItem[]>;
    conflicts: Record<string, string[]>;
    questions: Question[];
    open_questions: number;
    counts: { sources: number; facts: number; approved: number; open_questions: number };
    ai: AiStatus;
    site: Site | null;
};

export type Dashboard = {
    businesses: Business[];
    stats: { businesses: number; published: number; questions: number; facts: number };
};
