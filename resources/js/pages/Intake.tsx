import { useCallback, useEffect, useRef, useState } from 'react';
import { api, ApiError } from '../api';
import { Badge, Banner, Empty, Icon, LinkButton, SourceBadge, Spinner, navigate } from '../components/ui';
import type { Bundle, FactItem, Question } from '../types';

const FIELD_LABELS: Record<string, string> = {
    name: 'Business name',
    city: 'Town or city',
    about: 'Description',
    phone: 'Phone',
    email: 'Email',
    address: 'Address',
    website: 'Website',
    instagram: 'Instagram',
    facebook: 'Facebook',
    hours: 'Opening hours',
    service: 'Services',
    price: 'Prices',
    year: 'Established',
};

const FIELD_ORDER = ['name', 'city', 'about', 'phone', 'email', 'address', 'website', 'instagram', 'facebook', 'hours', 'service', 'price', 'year'];

export default function Intake({ businessId }: { businessId: number }) {
    const [bundle, setBundle] = useState<Bundle | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [busy, setBusy] = useState<string | null>(null);

    const load = useCallback(() => {
        api.business(businessId)
            .then(setBundle)
            .catch((err: ApiError) => setError(err.message));
    }, [businessId]);

    useEffect(load, [load]);

    const run = async (key: string, action: () => Promise<Bundle>, success?: string) => {
        setBusy(key);
        setError(null);
        setNotice(null);
        try {
            const next = await action();
            setBundle(next);
            if (success) setNotice(success);
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'That did not work. Nothing was changed.');
        } finally {
            setBusy(null);
        }
    };

    const buildSite = async () => {
        setBusy('build');
        setError(null);
        try {
            if (bundle?.site) {
                navigate(`/sites/${bundle.site.id}`);
                return;
            }
            const site = await api.createSite(businessId);
            navigate(`/sites/${site.id}`);
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'The site could not be built.');
            setBusy(null);
        }
    };

    if (error && !bundle) {
        return (
            <main className="container">
                <Banner tone="err" title="We could not load this intake">{error}</Banner>
                <div style={{ marginTop: 12 }}>
                    <LinkButton to="/dashboard" variant="ghost">Back to your websites</LinkButton>
                </div>
            </main>
        );
    }

    if (!bundle) {
        return (
            <main className="container">
                <div className="card card-pad row" style={{ gap: 10 }}>
                    <Spinner dark /> Loading your sources…
                </div>
            </main>
        );
    }

    const { business } = bundle;
    const openQuestions = bundle.questions.filter((question) => question.status === 'open');
    const answered = bundle.questions.filter((question) => question.status !== 'open');
    const injectionSources = bundle.sources.filter((source) => source.injection_flags.length > 0);
    const conflictFields = Object.keys(bundle.conflicts);
    const hasSite = Boolean(bundle.site);

    return (
        <main className="container">
            <div className="page-head">
                <div>
                    <p className="eyebrow">Step 2 of 3 · What we found</p>
                    <h1>{business.name}</h1>
                    <p className="sub">
                        {business.city ? `${business.city} · ` : ''}
                        {bundle.counts.sources} sources · {bundle.counts.facts} facts · {bundle.counts.approved} ready to use
                        {openQuestions.length > 0 ? ` · ${openQuestions.length} questions` : ''}
                    </p>
                </div>
                <div className="row" style={{ gap: 8 }}>
                    <LinkButton to="/dashboard" variant="ghost">All websites</LinkButton>
                    {hasSite ? (
                        <button className="btn primary" onClick={buildSite} disabled={busy === 'build'}>
                            {busy === 'build' ? <Spinner /> : null}
                            Open editor
                        </button>
                    ) : (
                        <button className="btn primary" onClick={buildSite} disabled={busy === 'build'}>
                            {busy === 'build' ? <Spinner /> : <Icon name="sparkle" />}
                            Build the website
                        </button>
                    )}
                </div>
            </div>

            {error ? <Banner tone="err" title="That did not work">{error}</Banner> : null}
            {notice ? <Banner tone="ok">{notice}</Banner> : null}

            {!bundle.ai.available ? (
                <div style={{ marginTop: 12 }}>
                    <Banner tone="info" title="AI is not configured">
                        The app still works: drafts are assembled word for word from your approved facts. Add an <span className="mono">AI_API_KEY</span> to
                        switch on AI copywriting, per-section regeneration and better tone changes.
                    </Banner>
                </div>
            ) : null}

            {injectionSources.length > 0 ? (
                <div style={{ marginTop: 12 }}>
                    <Banner tone="warn" title="Instructions were hidden in your files, and we ignored them">
                        {injectionSources.map((source) => (
                            <div key={source.id} className="small" style={{ marginTop: 6 }}>
                                <strong>{source.label}</strong> contained: <em>“{source.injection_flags[0]?.match}”</em>. It is stored as evidence only,
                                and it never became part of the instructions we give the AI.
                            </div>
                        ))}
                    </Banner>
                </div>
            ) : null}

            {conflictFields.length > 0 ? (
                <div style={{ marginTop: 12 }}>
                    <Banner tone="warn" title="Your sources disagree">
                        {conflictFields.map((field) => `${FIELD_LABELS[field] ?? field}`).join(', ')} — pick the right value below. Until you do, we leave it out of the site.
                    </Banner>
                </div>
            ) : null}

            <div className="intake-grid" style={{ marginTop: 18 }}>
                <div>
                    <section className="card card-pad">
                        <div className="card-head">
                            <div>
                                <h2>Questions for you</h2>
                                <p>We ask instead of guessing. Answers become facts with you as the source.</p>
                            </div>
                            <Badge tone={openQuestions.length > 0 ? 'warn' : 'ok'}>{openQuestions.length} open</Badge>
                        </div>

                        {openQuestions.length === 0 ? (
                            <Empty>{answered.length > 0 ? 'All answered. Rebuild the site to use the new answers.' : 'Nothing to ask yet.'}</Empty>
                        ) : (
                            openQuestions.map((question) => (
                                <QuestionCard
                                    key={question.id}
                                    question={question}
                                    busy={busy === `q-${question.id}`}
                                    onSubmit={(answer) =>
                                        run(`q-${question.id}`, () => api.answerQuestion(businessId, question.id, answer), 'Saved and applied to your facts.')
                                    }
                                />
                            ))
                        )}

                        {answered.length > 0 ? (
                            <details style={{ marginTop: 14 }}>
                                <summary className="small muted" style={{ cursor: 'pointer' }}>
                                    {answered.length} answered question{answered.length === 1 ? '' : 's'}
                                </summary>
                                <div className="stack-sm" style={{ marginTop: 8 }}>
                                    {answered.map((question) => (
                                        <div className="small" key={question.id}>
                                            <span className="muted">{question.prompt}</span> <strong>{question.answer}</strong>
                                        </div>
                                    ))}
                                </div>
                            </details>
                        ) : null}
                    </section>

                    <section className="card card-pad" style={{ marginTop: 16 }}>
                        <div className="card-head">
                            <div>
                                <h2>Facts, with receipts</h2>
                                <p>Each value keeps the quote it came from. Nothing here was invented.</p>
                            </div>
                            <Badge>{bundle.counts.facts} extracted</Badge>
                        </div>

                        {Object.keys(bundle.facts).length === 0 ? (
                            <Empty>
                                No facts yet. Add your website, a PDF price list, or type the details above.
                            </Empty>
                        ) : (
                            FIELD_ORDER.filter((field) => bundle.facts[field]?.length).map((field) => (
                                <FactGroup
                                    key={field}
                                    field={field}
                                    facts={bundle.facts[field]}
                                    conflicted={Boolean(bundle.conflicts[field])}
                                    busy={busy === `f-${field}`}
                                    onChoose={(value, factId) =>
                                        run(`f-${field}`, () => api.chooseFact(businessId, field, value, factId), `${FIELD_LABELS[field] ?? field} set.`)
                                    }
                                    onAdd={(value) => run(`f-${field}`, () => api.addFact(businessId, field, value), `${FIELD_LABELS[field] ?? field} added by you.`)}
                                />
                            ))
                        )}
                    </section>
                </div>

                <div>
                    <section className="card card-pad">
                        <div className="card-head">
                            <div>
                                <h2>Sources</h2>
                                <p>What we could read, and where we got stuck.</p>
                            </div>
                        </div>

                        {bundle.sources.length === 0 ? <Empty>Nothing yet.</Empty> : null}

                        {bundle.sources.map((source) => (
                            <div className="source-item" key={source.id}>
                                <div className="title">
                                    <strong className="break">{source.label}</strong>
                                    <SourceBadge status={source.status} />
                                </div>
                                <div className="detail row" style={{ gap: 6 }}>
                                    <span>{source.kind}</span>
                                    {source.chars > 0 ? <span>· {source.chars.toLocaleString()} chars read</span> : null}
                                    {source.meta.pages ? <span>· {source.meta.pages} pages</span> : null}
                                </div>
                                {source.url ? (
                                    <div className="detail break">
                                        <a href={source.url} target="_blank" rel="noreferrer noopener">
                                            {source.url}
                                        </a>
                                    </div>
                                ) : null}
                                {source.error ? <div className="detail warn-text">{source.error}</div> : null}
                                {source.meta.results.length > 0 ? (
                                    <div className="detail" style={{ marginTop: 6 }}>
                                        {source.meta.results.slice(0, 4).map((result) => (
                                            <div key={result.url} className="break" style={{ marginBottom: 4 }}>
                                                <a href={result.url} target="_blank" rel="noreferrer noopener">{result.title}</a>
                                            </div>
                                        ))}
                                    </div>
                                ) : null}
                                {source.preview && source.kind !== 'search' ? <div className="preview">{source.preview}</div> : null}
                                <div className="row" style={{ marginTop: 8, gap: 6 }}>
                                    <button
                                        className="btn ghost sm"
                                        onClick={() => run(`s-${source.id}`, () => api.removeSource(businessId, source.id), 'Source removed. Its facts stay until you remove them individually.')}
                                        disabled={busy === `s-${source.id}`}
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                        ))}

                        <div style={{ marginTop: 14 }} className="stack-sm">
                            <AddSource
                                busy={busy === 'add-url'}
                                onAdd={(url, kind) => run('add-url', () => api.addSource(businessId, url, kind), 'Link read and facts extracted.')}
                            />
                            <AddFiles
                                busy={busy === 'add-files'}
                                onAdd={(files) => run('add-files', () => api.uploadFiles(businessId, files), 'Files read.')}
                            />
                            <button
                                className="btn ghost sm"
                                onClick={() => run('research', () => api.research(businessId), 'Searched the web again.')}
                                disabled={busy === 'research'}
                            >
                                {busy === 'research' ? <Spinner dark /> : <Icon name="search" />} Search the web again
                            </button>
                        </div>
                    </section>

                    {bundle.photos.length > 0 ? (
                        <section className="card card-pad" style={{ marginTop: 16 }}>
                            <div className="card-head">
                                <div>
                                    <h2>Photos</h2>
                                    <p>{bundle.photos.length} uploaded, used in the gallery.</p>
                                </div>
                            </div>
                            <div className="grid cols-3" style={{ gap: 8, gridTemplateColumns: 'repeat(3, 1fr)' }}>
                                {bundle.photos.map((photo) => (
                                    <img
                                        key={photo.id}
                                        src={photo.url}
                                        alt={photo.name}
                                        style={{ width: '100%', aspectRatio: '1', objectFit: 'cover', borderRadius: 10, border: '1px solid var(--line)' }}
                                    />
                                ))}
                            </div>
                        </section>
                    ) : null}
                </div>
            </div>
        </main>
    );
}

function QuestionCard({ question, busy, onSubmit }: { question: Question; busy: boolean; onSubmit: (answer: string) => void }) {
    const [answer, setAnswer] = useState('');

    return (
        <div className="question">
            <div className="prompt">{question.prompt}</div>
            {question.reason ? <div className="reason">{question.reason}</div> : null}
            {question.options.length > 0 ? (
                <div className="options">
                    {question.options.map((option) => (
                        <button key={option} type="button" className="option-btn" onClick={() => onSubmit(option)} disabled={busy}>
                            {option}
                        </button>
                    ))}
                </div>
            ) : null}
            <div className="answer-row">
                <input
                    className="input sm"
                    value={answer}
                    onChange={(event) => setAnswer(event.target.value)}
                    placeholder={question.options.length > 0 ? 'Or type the correct answer' : 'Type your answer'}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && answer.trim()) onSubmit(answer.trim());
                    }}
                />
                <button className="btn primary sm" onClick={() => answer.trim() && onSubmit(answer.trim())} disabled={busy || answer.trim() === ''}>
                    {busy ? <Spinner /> : 'Answer'}
                </button>
            </div>
        </div>
    );
}

function FactGroup({
    field,
    facts,
    conflicted,
    busy,
    onChoose,
    onAdd,
}: {
    field: string;
    facts: FactItem[];
    conflicted: boolean;
    busy: boolean;
    onChoose: (value: string, factId: number) => void;
    onAdd: (value: string) => void;
}) {
    const [adding, setAdding] = useState(false);
    const [value, setValue] = useState('');
    const isList = ['service', 'price', 'hours', 'instagram', 'facebook'].includes(field);

    return (
        <div className="fact-group">
            <div className="fact-head">
                <h3>{FIELD_LABELS[field] ?? field}</h3>
                <div className="row" style={{ gap: 6 }}>
                    {conflicted ? <Badge tone="warn" dot>Disagreement</Badge> : null}
                    <Badge>{facts.length}</Badge>
                </div>
            </div>
            <div className="fact-body">
                {facts.map((fact) => (
                    <div className={`fact-option ${fact.status === 'chosen' ? 'chosen' : ''} ${fact.status === 'rejected' ? 'rejected' : ''}`} key={fact.id}>
                        <div className="grow">
                            <div className="value break">{fact.value}</div>
                            {fact.quote ? <div className="quote">“{fact.quote}”</div> : null}
                            <div className="origin">
                                {fact.origin === 'user' ? 'Provided by you' : fact.source?.label ?? 'Uploaded file'}
                                {fact.source?.url ? ' · linked' : ''}
                                {' · confidence '}
                                {Math.round(fact.confidence * 100)}%
                            </div>
                        </div>
                        {!isList && facts.length > 1 && fact.status !== 'chosen' ? (
                            <button className="btn ghost sm" onClick={() => onChoose(fact.value, fact.id)} disabled={busy}>
                                Use this
                            </button>
                        ) : null}
                    </div>
                ))}

                {isList || conflicted || facts.length === 0 ? (
                    adding ? (
                        <div className="row" style={{ marginTop: 8, gap: 8 }}>
                            <input className="input sm grow" value={value} onChange={(event) => setValue(event.target.value)} placeholder={`Add ${(FIELD_LABELS[field] ?? field).toLowerCase()}`} />
                            <button
                                className="btn primary sm"
                                onClick={() => {
                                    if (value.trim()) {
                                        onAdd(value.trim());
                                        setValue('');
                                        setAdding(false);
                                    }
                                }}
                                disabled={busy}
                            >
                                Save
                            </button>
                            <button className="btn ghost sm" onClick={() => setAdding(false)}>Cancel</button>
                        </div>
                    ) : (
                        <button className="btn ghost sm" style={{ marginTop: 8 }} onClick={() => setAdding(true)}>
                            <Icon name="plus" /> Add a value
                        </button>
                    )
                ) : null}
            </div>
        </div>
    );
}

function AddSource({ busy, onAdd }: { busy: boolean; onAdd: (url: string, kind: 'website' | 'social') => void }) {
    const [url, setUrl] = useState('');
    const [kind, setKind] = useState<'website' | 'social'>('website');

    return (
        <div className="row" style={{ gap: 8 }}>
            <input className="input sm grow" value={url} onChange={(event) => setUrl(event.target.value)} placeholder="Add another link" />
            <select className="select sm" value={kind} onChange={(event) => setKind(event.target.value as 'website' | 'social')} style={{ width: 120 }}>
                <option value="website">Website</option>
                <option value="social">Social</option>
            </select>
            <button className="btn ghost sm" disabled={busy || url.trim() === ''} onClick={() => { onAdd(url.trim(), kind); setUrl(''); }}>
                {busy ? <Spinner dark /> : <Icon name="link" />} Add
            </button>
        </div>
    );
}

function AddFiles({ busy, onAdd }: { busy: boolean; onAdd: (files: File[]) => void }) {
    const ref = useRef<HTMLInputElement>(null);

    return (
        <>
            <input
                ref={ref}
                type="file"
                multiple
                accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.txt,.csv"
                style={{ display: 'none' }}
                onChange={(event) => {
                    if (event.target.files?.length) onAdd(Array.from(event.target.files));
                    event.target.value = '';
                }}
            />
            <button className="btn ghost sm" onClick={() => ref.current?.click()} disabled={busy}>
                {busy ? <Spinner dark /> : <Icon name="file" />} Upload more files
            </button>
        </>
    );
}
