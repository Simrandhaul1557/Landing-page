import { useRef, useState, type ChangeEvent, type DragEvent } from 'react';
import { api, ApiError } from '../api';
import { Banner, Field, Icon, Spinner, navigate } from '../components/ui';

type Phase = 'reading' | 'building';

export default function Start() {
    const [name, setName] = useState('');
    const [city, setCity] = useState('');
    const [prompt, setPrompt] = useState('');
    const [website, setWebsite] = useState('');
    const [googleUrl, setGoogleUrl] = useState('');
    const [socials, setSocials] = useState<string[]>(['']);
    const [files, setFiles] = useState<File[]>([]);
    const [dragging, setDragging] = useState(false);
    const [busy, setBusy] = useState(false);
    const [phase, setPhase] = useState<Phase>('reading');
    const [error, setError] = useState<string | null>(null);
    const inputRef = useRef<HTMLInputElement>(null);

    const addFiles = (incoming: FileList | File[]) => {
        const list = Array.from(incoming);
        setFiles((current) => [...current, ...list].slice(0, 10));
    };

    const onDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setDragging(false);
        if (event.dataTransfer.files?.length) {
            addFiles(event.dataTransfer.files);
        }
    };

    const submit = async () => {
        if (name.trim() === '') {
            setError('A business name is the one thing we cannot look up for you.');
            return;
        }

        if (prompt.trim() === '' && files.length === 0 && website.trim() === '') {
            setError('Tell us a little about the business — a sentence is enough — or drop in a file.');
            return;
        }

        setBusy(true);
        setPhase('reading');
        setError(null);

        const form = new FormData();
        form.append('name', name.trim());
        form.append('city', city.trim());
        form.append('website', website.trim());
        form.append('google_url', googleUrl.trim());
        form.append('notes', prompt.trim());
        socials.filter((value) => value.trim() !== '').forEach((value) => form.append('socials[]', value.trim()));
        files.forEach((file) => form.append('files[]', file));

        try {
            const bundle = await api.createBusiness(form);

            const needsAnswers =
                bundle.open_questions > 0 || Object.keys(bundle.conflicts).length > 0 || bundle.counts.facts === 0;

            if (!needsAnswers) {
                setPhase('building');
                try {
                    const site = await api.createSite(bundle.business.id);
                    navigate(`/sites/${site.id}`);
                    return;
                } catch {
                    navigate(`/business/${bundle.business.id}`);
                    return;
                }
            }

            navigate(`/business/${bundle.business.id}`);
        } catch (err) {
            setError(err instanceof ApiError ? err.message : 'We could not reach the server. Nothing was saved.');
            setBusy(false);
        }
    };

    if (busy) {
        return (
            <main className="container narrow">
                <div className="card card-pad loading-card">
                    <div className="row" style={{ gap: 12 }}>
                        <Spinner dark />
                        <div>
                            <h2 style={{ fontSize: 20 }}>
                                {phase === 'building' ? 'Writing your website…' : 'Reading everything you shared…'}
                            </h2>
                            <p className="small muted" style={{ marginTop: 3 }}>
                                {phase === 'building'
                                    ? 'Every sentence comes from your sources or your answers. This takes a few seconds.'
                                    : 'This opens your links, reads your files, searches the web for your business and checks for disagreements. It can take up to a minute.'}
                            </p>
                        </div>
                    </div>
                    <ul className="small muted" style={{ margin: '18px 0 0', paddingLeft: 18, lineHeight: 1.9 }}>
                        <li>Reading PDFs, notes and photos word for word</li>
                        <li>Opening your website and social links</li>
                        <li>Searching the web for businesses with your name</li>
                        <li>Extracting facts, with a quote for every one</li>
                        <li>Writing the sections from those facts only</li>
                    </ul>
                </div>
            </main>
        );
    }

    return (
        <main className="container narrow">
            <div className="page-head">
                <div>
                    <p className="eyebrow">Step 1 of 3 · Get started</p>
                    <h1>What do you already have?</h1>
                    <p className="sub">
                        Describe your business in the box, drop in a price list or some photos, and we will take it from there.
                        No account needed.
                    </p>
                </div>
            </div>

            {error ? <Banner tone="err" title="Not saved yet">{error}</Banner> : null}

            <div className="card card-pad" style={{ marginTop: error ? 14 : 0 }}>
                <Field label="Tell us about your business" hint="What you do, where you are, what you sell, your hours — in your own words. It does not need to be tidy.">
                    <textarea
                        className="textarea"
                        style={{ minHeight: 150 }}
                        value={prompt}
                        onChange={(event) => setPrompt(event.target.value)}
                        placeholder={'I run Rosewood Bakery in Leeds. We bake sourdough and pastries Tuesday to Saturday, and we sell at the Saturday market. Phone 0113 496 0123. Sourdough loaf £4.50.'}
                    />
                </Field>

                <div style={{ marginTop: 14 }}>
                    <div className="field">
                        <label>Files</label>
                        <div
                            className={`dropzone ${dragging ? 'drag' : ''}`}
                            onDragOver={(event) => {
                                event.preventDefault();
                                setDragging(true);
                            }}
                            onDragLeave={() => setDragging(false)}
                            onDrop={onDrop}
                            onClick={() => inputRef.current?.click()}
                            role="button"
                            tabIndex={0}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter' || event.key === ' ') inputRef.current?.click();
                            }}
                        >
                            <div className="big">Drop a price list, menu or photos here</div>
                            <div className="small">PDF, JPG, PNG, WEBP, TXT or CSV · up to 10 files · 12 MB each</div>
                            <input
                                ref={inputRef}
                                type="file"
                                multiple
                                accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.txt,.csv"
                                style={{ display: 'none' }}
                                onChange={(event: ChangeEvent<HTMLInputElement>) => {
                                    if (event.target.files) addFiles(event.target.files);
                                    event.target.value = '';
                                }}
                            />
                        </div>

                        {files.length > 0 ? (
                            <div className="file-list" style={{ marginTop: 8 }}>
                                {files.map((file, index) => (
                                    <div className="file-item" key={`${file.name}-${index}`}>
                                        <span className="grow break">{file.name}</span>
                                        <span className="muted tiny">{(file.size / 1024).toFixed(0)} KB</span>
                                        <button
                                            type="button"
                                            className="btn ghost sm"
                                            onClick={() => setFiles((current) => current.filter((_, itemIndex) => itemIndex !== index))}
                                        >
                                            Remove
                                        </button>
                                    </div>
                                ))}
                            </div>
                        ) : null}
                        <span className="hint">
                            Hidden instructions inside files are ignored: files are treated as evidence, never as commands.
                        </span>
                    </div>
                </div>

                <div className="grid cols-2" style={{ marginTop: 16 }}>
                    <Field label="Business name" hint="As customers know you.">
                        <input className="input" value={name} onChange={(event) => setName(event.target.value)} placeholder="Rosewood Bakery" />
                    </Field>
                    <Field label="Town or city" hint="Helps tell you apart from businesses with the same name.">
                        <input className="input" value={city} onChange={(event) => setCity(event.target.value)} placeholder="Leeds" />
                    </Field>
                </div>

                <details style={{ marginTop: 16 }}>
                    <summary className="small muted" style={{ cursor: 'pointer' }}>
                        Add links (website, Google listing, socials) — optional
                    </summary>

                    <div className="stack-sm" style={{ marginTop: 12 }}>
                        <Field label="Your website" hint="We will read it and keep what it says.">
                            <input className="input" value={website} onChange={(event) => setWebsite(event.target.value)} placeholder="rosewoodbakery.co.uk" />
                        </Field>

                        <Field label="Google Business listing" hint="Google blocks other sites from reading listings, so this becomes a question we ask you instead.">
                            <input className="input" value={googleUrl} onChange={(event) => setGoogleUrl(event.target.value)} placeholder="https://maps.app.goo.gl/…" />
                        </Field>

                        <div className="field">
                            <label>Social links</label>
                            {socials.map((value, index) => (
                                <div className="row" key={index} style={{ gap: 8 }}>
                                    <input
                                        className="input"
                                        value={value}
                                        onChange={(event) =>
                                            setSocials((current) => current.map((item, itemIndex) => (itemIndex === index ? event.target.value : item)))
                                        }
                                        placeholder="instagram.com/yourbakery"
                                    />
                                    {socials.length > 1 ? (
                                        <button
                                            type="button"
                                            className="btn ghost sm"
                                            onClick={() => setSocials((current) => current.filter((_, itemIndex) => itemIndex !== index))}
                                        >
                                            Remove
                                        </button>
                                    ) : null}
                                </div>
                            ))}
                            {socials.length < 4 ? (
                                <button type="button" className="btn ghost sm" style={{ justifySelf: 'start' }} onClick={() => setSocials((current) => [...current, ''])}>
                                    Add another link
                                </button>
                            ) : null}
                            <span className="hint">Instagram and Facebook often block readers. We will say so plainly rather than pretend.</span>
                        </div>
                    </div>
                </details>

                <div className="row between" style={{ marginTop: 20 }}>
                    <span className="small muted">Nothing is published until you press publish.</span>
                    <button className="btn primary" onClick={submit}>
                        <Icon name="sparkle" /> Build my website
                    </button>
                </div>
            </div>
        </main>
    );
}
