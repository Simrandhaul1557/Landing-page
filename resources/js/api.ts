import type { Bundle, Dashboard, Site } from './types';

export class ApiError extends Error {
    status: number;

    constructor(message: string, status: number) {
        super(message);
        this.status = status;
    }
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');

    if (options.body && !(options.body instanceof FormData) && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    const response = await fetch(`/api${path}`, { ...options, headers, credentials: 'same-origin' });

    if (response.status === 204) {
        return undefined as T;
    }

    const text = await response.text();
    let data: unknown = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = null;
    }

    if (!response.ok) {
        const payload = data as { message?: string; errors?: Record<string, string[]> } | null;
        const firstError = payload?.errors ? Object.values(payload.errors)[0]?.[0] : undefined;
        throw new ApiError(
            payload?.message || firstError || `Something went wrong (HTTP ${response.status}).`,
            response.status,
        );
    }

    return data as T;
}

export const api = {
    dashboard: () => request<Dashboard>('/dashboard'),

    createBusiness: (form: FormData) =>
        request<Bundle>('/businesses', { method: 'POST', body: form }),

    business: (id: number) => request<Bundle>(`/businesses/${id}`),

    deleteBusiness: (id: number) => request<void>(`/businesses/${id}`, { method: 'DELETE' }),

    research: (id: number) => request<Bundle>(`/businesses/${id}/research`, { method: 'POST' }),

    addSource: (id: number, url: string, kind: 'website' | 'social' = 'website') =>
        request<Bundle>(`/businesses/${id}/sources`, {
            method: 'POST',
            body: JSON.stringify({ url, kind }),
        }),

    removeSource: (businessId: number, sourceId: number) =>
        request<Bundle>(`/businesses/${businessId}/sources/${sourceId}`, { method: 'DELETE' }),

    uploadFiles: (id: number, files: File[]) => {
        const form = new FormData();
        files.forEach((file) => form.append('files[]', file));
        return request<Bundle>(`/businesses/${id}/files`, { method: 'POST', body: form });
    },

    addFact: (id: number, field: string, value: string) =>
        request<Bundle>(`/businesses/${id}/facts`, {
            method: 'POST',
            body: JSON.stringify({ field, value }),
        }),

    chooseFact: (id: number, field: string, value: string, factId?: number) =>
        request<Bundle>(`/businesses/${id}/facts/choose`, {
            method: 'POST',
            body: JSON.stringify({ field, value, fact_id: factId }),
        }),

    answerQuestion: (businessId: number, questionId: number, answer: string) =>
        request<Bundle>(`/businesses/${businessId}/questions/${questionId}`, {
            method: 'POST',
            body: JSON.stringify({ answer }),
        }),

    createSite: (businessId: number) =>
        request<Site>('/sites', { method: 'POST', body: JSON.stringify({ business_id: businessId }) }),

    site: (id: number) => request<Site>(`/sites/${id}`),

    updateTheme: (id: number, theme: { palette?: string; font?: string }) =>
        request<Site>(`/sites/${id}`, { method: 'PATCH', body: JSON.stringify({ theme }) }),

    publish: (id: number) => request<Site>(`/sites/${id}/publish`, { method: 'POST' }),

    unpublish: (id: number) => request<Site>(`/sites/${id}/unpublish`, { method: 'POST' }),

    regenerateSite: (id: number) => request<Site>(`/sites/${id}/regenerate`, { method: 'POST' }),

    updateSection: (
        siteId: number,
        sectionId: number,
        payload: { heading?: string | null; subheading?: string | null; body?: string | null; items?: Record<string, string>[]; status?: string },
    ) => request<Site>(`/sites/${siteId}/sections/${sectionId}`, { method: 'PATCH', body: JSON.stringify(payload) }),

    regenerateSection: (siteId: number, sectionId: number, instruction: string) =>
        request<{ site: Site; note: string | null; driver: string }>(
            `/sites/${siteId}/sections/${sectionId}/regenerate`,
            { method: 'POST', body: JSON.stringify({ instruction }) },
        ),

    addSection: (siteId: number, type: string) =>
        request<Site>(`/sites/${siteId}/sections`, { method: 'POST', body: JSON.stringify({ type }) }),

    deleteSection: (siteId: number, sectionId: number) =>
        request<Site>(`/sites/${siteId}/sections/${sectionId}`, { method: 'DELETE' }),

    moveSection: (siteId: number, sectionId: number, direction: 'up' | 'down') =>
        request<Site>(`/sites/${siteId}/sections/${sectionId}/move`, {
            method: 'POST',
            body: JSON.stringify({ direction }),
        }),
};
