import { useEffect, useState } from 'react';
import { Badge, usePath, LinkButton } from './components/ui';
import Dashboard from './pages/Dashboard';
import Editor from './pages/Editor';
import Intake from './pages/Intake';
import Start from './pages/Start';
import type { AiStatus } from './types';

export default function App() {
    const path = usePath();
    const [ai, setAi] = useState<AiStatus | null>(null);

    useEffect(() => {
        fetch('/api/status', { headers: { Accept: 'application/json' } })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => setAi(data?.ai ?? null))
            .catch(() => setAi(null));
    }, []);

    const businessMatch = path.match(/^\/business\/(\d+)$/);
    const siteMatch = path.match(/^\/sites\/(\d+)$/);

    let page = <Dashboard />;

    if (path === '/start' || path === '/new') {
        page = <Start />;
    } else if (businessMatch) {
        page = <Intake businessId={Number(businessMatch[1])} />;
    } else if (siteMatch) {
        page = <Editor siteId={Number(siteMatch[1])} />;
    }

    return (
        <div className="app-shell">
            <header className="topbar">
                <div className="topbar-inner">
                    <a className="brandmark" href="/dashboard" onClick={(event) => { event.preventDefault(); window.history.pushState({}, '', '/dashboard'); window.dispatchEvent(new PopStateEvent('popstate')); }}>
                        <span className="mark">A</span>
                        <span>
                            <span className="name">AI Builds My Website</span>
                            <br />
                            <span className="tag">Facts in, website out</span>
                        </span>
                    </a>

                    <div className="nav-actions">
                        {ai ? (
                            <Badge tone={ai.available ? 'ok' : 'warn'} dot>
                                {ai.available ? `AI ready · ${ai.model}` : 'AI offline · fact-only drafts'}
                            </Badge>
                        ) : null}
                        <a className="btn ghost sm" href="/" style={{ marginRight: 2 }}>
                            Homepage
                        </a>
                        <LinkButton to="/dashboard" variant="ghost" className="sm">
                            My websites
                        </LinkButton>
                        <LinkButton to="/start" variant="primary" className="sm">
                            Get started
                        </LinkButton>
                    </div>
                </div>
            </header>

            {page}
        </div>
    );
}
