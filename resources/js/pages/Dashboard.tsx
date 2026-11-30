import { useEffect, useState } from 'react';
import { api, ApiError } from '../api';
import { Badge, Empty, LinkButton, Spinner, navigate } from '../components/ui';
import type { Dashboard as DashboardData } from '../types';

export default function Dashboard() {
    const [data, setData] = useState<DashboardData | null>(null);
    const [error, setError] = useState<string | null>(null);

    const load = () => {
        setError(null);
        api.dashboard()
            .then(setData)
            .catch((err: ApiError) => setError(err.message));
    };

    useEffect(load, []);

    return (
        <main className="container">
            <section id="library">
                <div className="page-head">
                    <div>
                        <p className="eyebrow">Your workspace</p>
                        <h1>Your websites</h1>
                        <p className="sub">
                            Every business you have started, with its sources, facts, open questions and drafts. Everything is stored in MySQL.
                        </p>
                    </div>
                </div>

                {error ? (
                    <div className="banner err">{error}</div>
                ) : !data ? (
                    <div className="card card-pad row" style={{ gap: 10 }}>
                        <Spinner dark /> Loading your websites…
                    </div>
                ) : (
                    <>
                        <div className="grid cols-4" style={{ marginBottom: 18 }}>
                            <div className="stat">
                                <div className="n">{data.stats.businesses}</div>
                                <div className="l">Businesses</div>
                            </div>
                            <div className="stat">
                                <div className="n">{data.stats.facts}</div>
                                <div className="l">Facts collected</div>
                            </div>
                            <div className="stat">
                                <div className="n">{data.stats.questions}</div>
                                <div className="l">Open questions</div>
                            </div>
                            <div className="stat">
                                <div className="n">{data.stats.published}</div>
                                <div className="l">Published sites</div>
                            </div>
                        </div>

                        {data.businesses.length === 0 ? (
                            <Empty>
                                <p style={{ marginBottom: 12 }}>Nothing here yet. Your first website starts with a business name and a sentence.</p>
                                <LinkButton to="/start" variant="primary">
                                    Get started
                                </LinkButton>
                            </Empty>
                        ) : (
                            <div>
                                {data.businesses.map((business) => (
                                    <div className="biz-row" key={business.id}>
                                        <div>
                                            <div className="row" style={{ gap: 8 }}>
                                                <strong style={{ fontSize: 15.5 }}>{business.name}</strong>
                                                {business.city ? <span className="small muted">{business.city}</span> : null}
                                                {business.site ? (
                                                    business.site.status === 'published' ? (
                                                        <Badge tone="ok" dot>Published</Badge>
                                                    ) : (
                                                        <Badge>Draft</Badge>
                                                    )
                                                ) : (
                                                    <Badge tone="info">Intake</Badge>
                                                )}
                                                {business.open_questions > 0 ? (
                                                    <Badge tone="warn" dot>{business.open_questions} to answer</Badge>
                                                ) : null}
                                                {business.site?.mode === 'offline' ? <Badge tone="info">Fact-only</Badge> : null}
                                            </div>
                                            <div className="small muted" style={{ marginTop: 3 }}>
                                                {business.facts} facts · added {business.created_at ? new Date(business.created_at).toLocaleDateString() : 'just now'}
                                            </div>
                                        </div>
                                        <div className="row" style={{ gap: 8 }}>
                                            <button className="btn ghost sm" onClick={() => navigate(`/business/${business.id}`)}>
                                                Sources &amp; facts
                                            </button>
                                            {business.site ? (
                                                <button className="btn primary sm" onClick={() => navigate(`/sites/${business.site?.id}`)}>
                                                    Open editor
                                                </button>
                                            ) : (
                                                <button className="btn primary sm" onClick={() => navigate(`/business/${business.id}`)}>
                                                    Build website
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </>
                )}
            </section>
        </main>
    );
}
