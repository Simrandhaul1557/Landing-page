import { useCallback, useEffect, useMemo, useState } from 'react';
import { api, ApiError } from '../api';
import { Badge, Banner, Icon, LinkButton, Spinner } from '../components/ui';
import type { Section, Site } from '../types';

const ITEM_FIELDS: Record<string, string[]> = {
    hero: ['label'],
    services: ['name', 'detail'],
    pricing: ['name', 'price'],
    hours: ['text'],
    contact: ['label', 'value', 'href'],
    footer: ['label', 'href'],
    gallery: [],
    about: [],
};

const SECTION_LABELS: Record<string, string> = {
    hero: 'Hero',
    about: 'About',
    services: 'Services',
    pricing: 'Prices',
    gallery: 'Gallery',
    hours: 'Opening hours',
    contact: 'Contact',
    footer: 'Footer',
};

export default function Editor({ siteId }: { siteId: number }) {
    const [site, setSite] = useState<Site | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [busy, setBusy] = useState<string | null>(null);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [previewKey, setPreviewKey] = useState(0);
    const [form, setForm] = useState<{ heading: string; subheading: string; body: string; items: Record<string, string>[] }>({
        heading: '',
        subheading: '',
        body: '',
        items: [],
    });
    const [instruction, setInstruction] = useState('');
    const [newType, setNewType] = useState('services');
    const [copied, setCopied] = useState(false);

    const apply = useCallback((next: Site, bumpPreview = true) => {
        setSite(next);
        if (bumpPreview) setPreviewKey((key) => key + 1);
    }, []);

    useEffect(() => {
        api.site(siteId)
            .then((next) => {
                setSite(next);
                setSelectedId(next.sections[0]?.id ?? null);
            })
            .catch((err: ApiError) => setError(err.message));
    }, [siteId]);

    const selected = useMemo(() => site?.sections.find((section) => section.id === selectedId) ?? null, [site, selectedId]);

    useEffect(() => {
        if (!selected) return;
        setForm({
            heading: selected.heading ?? '',
            subheading: selected.subheading ?? '',
            body: selected.body ?? '',
            items: (selected.items ?? []).map((item) => ({ ...item })),
        });
        setInstruction('');
    }, [selectedId, selected?.updated_at]);

    const run = async (key: string, action: () => Promise<Site>, success?: string) => {
        setBusy(key);
        setError(null);
        setNotice(null);
        try {
            const next = await action();
            apply(next);
            if (success) setNotice(success);
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'That did not work. Nothing was changed.');
            if (err instanceof ApiError && err.status === 503) {
                api.site(siteId).then(setSite).catch(() => undefined);
            }
        } finally {
            setBusy(null);
        }
    };

    const saveSection = async () => {
        if (!selected) return;
        const payload = {
            heading: form.heading,
            subheading: form.subheading,
            body: form.body,
            items: form.items.filter((item) => Object.values(item).some((value) => value?.trim())),
            status: 'ready' as const,
        };

        try {
            setBusy('save');
            setError(null);
            const next = await api.updateSection(siteId, selected.id, payload);
            apply(next);
            setNotice('Section saved. A copy of the old version is kept in the history.');
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'Could not save that section.');
        } finally {
            setBusy(null);
        }
    };

    const regenerateSection = async () => {
        if (!selected) return;
        setBusy('regen');
        setError(null);
        setNotice(null);
        try {
            const result = await api.regenerateSection(siteId, selected.id, instruction.trim());
            apply(result.site);
            setNotice(result.note ?? 'Section regenerated with AI.');
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'Regeneration failed.');
            if (err instanceof ApiError && err.status === 503) {
                api.site(siteId).then(setSite).catch(() => undefined);
            }
        } finally {
            setBusy(null);
        }
    };

    const publish = async (next: boolean) => {
        if (!site) return;
        await run(next ? 'publish' : 'unpublish', () => (next ? api.publish(site.id) : api.unpublish(site.id)), next ? 'Your website is live.' : 'Your website is offline again.');
    };

    if (!site) {
        return (
            <main className="container">
                {error ? <Banner tone="err" title="Could not open the editor">{error}</Banner> : (
                    <div className="card card-pad row" style={{ gap: 10 }}>
                        <Spinner dark /> Opening your draft…
                    </div>
                )}
                <div style={{ marginTop: 12 }}>
                    <LinkButton to="/dashboard" variant="ghost">Back to your websites</LinkButton>
                </div>
            </main>
        );
    }

    const publicUrl = `${window.location.origin}${site.public_path}`;
    const hidden = site.sections.filter((section) => section.status === 'needs_input');

    return (
        <main className="container">
            <div className="page-head">
                <div>
                    <p className="eyebrow">Step 3 of 3 · Edit &amp; publish</p>
                    <h1>{site.business_name}</h1>
                    <p className="sub">
                        {site.mode === 'ai' ? 'Written with AI from your approved facts.' : 'Written from your approved facts only.'}
                        {' '}
                        {site.status === 'published' ? 'Live now.' : 'Not published yet.'}
                    </p>
                </div>
                <div className="row" style={{ gap: 8 }}>
                    <LinkButton to={`/business/${site.business_id}`} variant="ghost">
                        Sources &amp; facts
                    </LinkButton>
                    <a className="btn ghost" href={site.preview_path} target="_blank" rel="noreferrer noopener">
                        <Icon name="external" /> Full preview
                    </a>
                    {site.status === 'published' ? (
                        <button className="btn ghost" onClick={() => publish(false)} disabled={busy === 'publish' || busy === 'unpublish'}>
                            Unpublish
                        </button>
                    ) : null}
                    <button className="btn primary" onClick={() => publish(true)} disabled={busy === 'publish'}>
                        {busy === 'publish' ? <Spinner /> : <Icon name="globe" />}
                        {site.status === 'published' ? 'Publish changes' : 'Publish'}
                    </button>
                </div>
            </div>

            {error ? <Banner tone="err" title="Heads up">{error}</Banner> : null}
            {notice ? <Banner tone="ok">{notice}</Banner> : null}
            {site.warnings.map((warning) => (
                <div key={warning} style={{ marginTop: 10 }}>
                    <Banner tone="info" title="How this draft was made">{warning}</Banner>
                </div>
            ))}

            {site.open_questions.length > 0 ? (
                <div style={{ marginTop: 10 }}>
                    <Banner tone="warn" title={`${site.open_questions.length} question${site.open_questions.length === 1 ? '' : 's'} still open`}>
                        {site.open_questions.slice(0, 3).map((question) => question.prompt).join(' · ')}
                        {' '}
                        <a href={`/business/${site.business_id}`}>Answer them</a> and rebuild to include the details.
                    </Banner>
                </div>
            ) : null}

            {hidden.length > 0 ? (
                <div style={{ marginTop: 10 }}>
                    <Banner tone="warn" title={`${hidden.length} section${hidden.length === 1 ? '' : 's'} hidden on the published site`}>
                        {hidden.map((section) => SECTION_LABELS[section.type] ?? section.type).join(', ')} — they are waiting for details we do not have.
                    </Banner>
                </div>
            ) : null}

            <div className="editor-layout" style={{ marginTop: 18 }}>
                <div className="editor-pane">
                    <div className="sidebar-card">
                        <div className="row between">
                            <div>
                                <div className="small muted">Public address</div>
                                <div className="mono break">{site.status === 'published' ? publicUrl : 'Not public yet'}</div>
                            </div>
                            {site.status === 'published' ? (
                                <button
                                    className="btn ghost sm"
                                    onClick={() => {
                                        navigator.clipboard?.writeText(publicUrl);
                                        setCopied(true);
                                        window.setTimeout(() => setCopied(false), 1600);
                                    }}
                                >
                                    {copied ? 'Copied' : 'Copy'}
                                </button>
                            ) : null}
                        </div>

                        <div className="row" style={{ marginTop: 12, gap: 8 }}>
                            <Badge tone={site.status === 'published' ? 'ok' : 'neutral'} dot>
                                {site.status === 'published' ? 'Published' : 'Draft'}
                            </Badge>
                            <Badge tone={site.mode === 'ai' ? 'info' : 'warn'}>
                                {site.mode === 'ai' ? 'AI copy' : 'Fact-only copy'}
                            </Badge>
                            <Badge>{site.sections.length} sections</Badge>
                        </div>

                        <div style={{ marginTop: 14 }}>
                            <div className="small muted" style={{ marginBottom: 6 }}>Palette</div>
                            <div className="swatches">
                                {Object.entries(site.themes).map(([key, theme]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        title={theme.name}
                                        aria-label={theme.name}
                                        className={`swatch ${site.theme.palette === key ? 'active' : ''}`}
                                        style={{ background: theme.accent }}
                                        onClick={() => run('theme', () => api.updateTheme(site.id, { palette: key }))}
                                    />
                                ))}
                            </div>
                            <div className="row" style={{ marginTop: 10, gap: 6 }}>
                                <button
                                    className={`btn sm ${site.theme.font === 'serif' ? 'primary' : 'ghost'}`}
                                    onClick={() => run('theme', () => api.updateTheme(site.id, { font: 'serif' }))}
                                >
                                    Serif
                                </button>
                                <button
                                    className={`btn sm ${site.theme.font === 'sans' ? 'primary' : 'ghost'}`}
                                    onClick={() => run('theme', () => api.updateTheme(site.id, { font: 'sans' }))}
                                >
                                    Sans
                                </button>
                                <button
                                    className="btn ghost sm"
                                    style={{ marginLeft: 'auto' }}
                                    onClick={() => {
                                        if (window.confirm('Rebuild every section from your facts? Your hand edits stay in the revision history but will be replaced on the page.')) {
                                            run('rebuild', () => api.regenerateSite(site.id), 'Whole site rebuilt.');
                                        }
                                    }}
                                    disabled={busy === 'rebuild'}
                                >
                                    {busy === 'rebuild' ? <Spinner dark /> : <Icon name="refresh" />} Rebuild all
                                </button>
                            </div>
                        </div>
                    </div>

                    <div className="sidebar-card" style={{ marginTop: 14 }}>
                        <div className="row between" style={{ marginBottom: 8 }}>
                            <strong className="small">Sections</strong>
                            <span className="tiny muted">Click to edit</span>
                        </div>
                        <div className="section-list">
                            {site.sections.map((section, index) => (
                                <button
                                    key={section.id}
                                    className={`section-chip ${selectedId === section.id ? 'active' : ''}`}
                                    onClick={() => setSelectedId(section.id)}
                                >
                                    <span className="num">{index + 1}</span>
                                    <span className="type">{SECTION_LABELS[section.type] ?? section.type}</span>
                                    <span className="state">
                                        {section.status === 'needs_input' ? <Badge tone="warn">Needs details</Badge> : <Badge tone="ok">Ready</Badge>}
                                    </span>
                                </button>
                            ))}
                        </div>

                        <div className="row" style={{ marginTop: 10, gap: 6 }}>
                            <select className="select sm grow" value={newType} onChange={(event) => setNewType(event.target.value)}>
                                {Object.entries(SECTION_LABELS).map(([key, label]) => (
                                    <option key={key} value={key}>{label}</option>
                                ))}
                            </select>
                            <button
                                className="btn ghost sm"
                                onClick={async () => {
                                    const next = await api.addSection(site.id, newType).catch((err: ApiError) => {
                                        setError(err.message);
                                        return null;
                                    });
                                    if (next) {
                                        apply(next);
                                        const added = next.sections.find((section) => section.type === newType);
                                        setSelectedId(added?.id ?? selectedId);
                                    }
                                }}
                            >
                                <Icon name="plus" /> Add
                            </button>
                        </div>
                    </div>

                    {selected ? (
                        <div className="sidebar-card" style={{ marginTop: 14 }}>
                            <div className="row between" style={{ marginBottom: 10 }}>
                                <div>
                                    <strong className="small">{SECTION_LABELS[selected.type] ?? selected.type}</strong>
                                    <div className="tiny muted">
                                        {selected.status === 'needs_input' ? 'Hidden until it has details' : 'Visible on the site'}
                                    </div>
                                </div>
                                <div className="row" style={{ gap: 4 }}>
                                    <button className="btn icon" title="Move up" onClick={() => run('move', () => api.moveSection(site.id, selected.id, 'up'))}>
                                        <Icon name="up" />
                                    </button>
                                    <button className="btn icon" title="Move down" onClick={() => run('move', () => api.moveSection(site.id, selected.id, 'down'))}>
                                        <Icon name="down" />
                                    </button>
                                    <button
                                        className="btn icon"
                                        title="Delete section"
                                        onClick={async () => {
                                            if (!window.confirm('Delete this section?')) return;
                                            const next = await api.deleteSection(site.id, selected.id).catch((err: ApiError) => {
                                                setError(err.message);
                                                return null;
                                            });
                                            if (next) {
                                                apply(next);
                                                setSelectedId(next.sections[0]?.id ?? null);
                                            }
                                        }}
                                    >
                                        <Icon name="trash" />
                                    </button>
                                </div>
                            </div>

                            {selected.flags.unverified?.length ? (
                                <div style={{ marginBottom: 10 }}>
                                    <Banner tone="warn" title="Check this before publishing">
                                        This section mentions {selected.flags.unverified.map((item) => item.value).join(', ')}, which is not in your approved facts. Edit it or add the detail as a fact.
                                    </Banner>
                                </div>
                            ) : null}

                            <div className="stack-sm">
                                <div className="field">
                                    <label>Heading</label>
                                    <input className="input sm" value={form.heading} onChange={(event) => setForm({ ...form, heading: event.target.value })} />
                                </div>
                                <div className="field">
                                    <label>Subheading</label>
                                    <input className="input sm" value={form.subheading} onChange={(event) => setForm({ ...form, subheading: event.target.value })} />
                                </div>
                                <div className="field">
                                    <label>Body</label>
                                    <textarea className="textarea" style={{ minHeight: 110 }} value={form.body} onChange={(event) => setForm({ ...form, body: event.target.value })} />
                                </div>

                                {(ITEM_FIELDS[selected.type] ?? []).length > 0 ? (
                                    <div className="field">
                                        <label>Items</label>
                                        <div className="stack-sm">
                                            {form.items.map((item, index) => (
                                                <div className="row" key={index} style={{ gap: 6 }}>
                                                    {(ITEM_FIELDS[selected.type] ?? []).map((key) => (
                                                        <input
                                                            key={key}
                                                            className="input sm"
                                                            style={{ flex: 1, minWidth: 90 }}
                                                            placeholder={key}
                                                            value={item[key] ?? ''}
                                                            onChange={(event) => {
                                                                const items = form.items.map((row, rowIndex) =>
                                                                    rowIndex === index ? { ...row, [key]: event.target.value } : row,
                                                                );
                                                                setForm({ ...form, items });
                                                            }}
                                                        />
                                                    ))}
                                                    <button
                                                        className="btn icon"
                                                        title="Remove item"
                                                        onClick={() => setForm({ ...form, items: form.items.filter((_, rowIndex) => rowIndex !== index) })}
                                                    >
                                                        <Icon name="trash" />
                                                    </button>
                                                </div>
                                            ))}
                                            <button
                                                className="btn ghost sm"
                                                style={{ justifySelf: 'start' }}
                                                onClick={() =>
                                                    setForm({
                                                        ...form,
                                                        items: [...form.items, Object.fromEntries((ITEM_FIELDS[selected.type] ?? []).map((key) => [key, '']))],
                                                    })
                                                }
                                            >
                                                <Icon name="plus" /> Add item
                                            </button>
                                        </div>
                                    </div>
                                ) : selected.type === 'gallery' ? (
                                    <div className="small muted">Gallery images come from your uploaded photos. Rebuild all to refresh them.</div>
                                ) : null}

                                <button className="btn primary" onClick={saveSection} disabled={busy === 'save'}>
                                    {busy === 'save' ? <Spinner /> : <Icon name="check" />} Save section
                                </button>

                                <div style={{ borderTop: '1px solid var(--line)', paddingTop: 12, marginTop: 4 }}>
                                    <div className="field">
                                        <label>Regenerate this section</label>
                                        <textarea
                                            className="textarea"
                                            style={{ minHeight: 70 }}
                                            value={instruction}
                                            onChange={(event) => setInstruction(event.target.value)}
                                            placeholder="Shorter and warmer. Mention the Saturday bread table."
                                        />
                                    </div>
                                    <button className="btn subtle" style={{ marginTop: 8 }} onClick={regenerateSection} disabled={busy === 'regen'}>
                                        {busy === 'regen' ? <Spinner dark /> : <Icon name="sparkle" />}
                                        {site.mode === 'ai' ? 'Regenerate with AI' : 'Rebuild from facts'}
                                    </button>
                                    {site.mode !== 'ai' ? (
                                        <div className="tiny muted" style={{ marginTop: 6 }}>
                                            Without an AI key, this re-writes the section from your facts. Tone instructions need AI.
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                        </div>
                    ) : null}
                </div>

                <div>
                    <div className="preview-shell">
                        <div className="preview-bar">
                            <span className="dots"><span /><span /><span /></span>
                            <span className="tiny muted grow break">{site.status === 'published' ? publicUrl : `Preview · ${site.slug}`}</span>
                            <button className="btn icon" title="Refresh preview" onClick={() => setPreviewKey((key) => key + 1)}>
                                <Icon name="refresh" />
                            </button>
                        </div>
                        <iframe
                            key={previewKey}
                            className="preview-frame"
                            title="Website preview"
                            src={`${site.preview_path}?v=${previewKey}`}
                        />
                    </div>

                    <div className="card card-pad" style={{ marginTop: 14 }}>
                        <div className="row between">
                            <div>
                                <strong className="small">Kept honest by design</strong>
                                <p className="tiny muted" style={{ marginTop: 3 }}>
                                    Every value on the page came from your sources or your answers. Contact details that are not in your facts get flagged before publishing.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    );
}
