import { useEffect, useState, type ReactNode } from 'react';

export function navigate(to: string): void {
    if (window.location.pathname === to) return;
    window.history.pushState({}, '', to);
    window.dispatchEvent(new PopStateEvent('popstate'));
    window.scrollTo({ top: 0 });
}

export function usePath(): string {
    const [path, setPath] = useState(window.location.pathname);

    useEffect(() => {
        const onChange = () => setPath(window.location.pathname);
        window.addEventListener('popstate', onChange);
        return () => window.removeEventListener('popstate', onChange);
    }, []);

    return path;
}

export function LinkButton({
    to,
    children,
    variant = 'primary',
    className = '',
}: {
    to: string;
    children: ReactNode;
    variant?: 'primary' | 'ghost' | 'subtle';
    className?: string;
}) {
    return (
        <a
            href={to}
            className={`btn ${variant} ${className}`}
            onClick={(event) => {
                event.preventDefault();
                navigate(to);
            }}
        >
            {children}
        </a>
    );
}

type BadgeTone = 'ok' | 'warn' | 'err' | 'info' | 'neutral';

export function Badge({ tone = 'neutral', children, dot = false }: { tone?: BadgeTone; children: ReactNode; dot?: boolean }) {
    return <span className={`badge ${tone === 'neutral' ? '' : tone} ${dot ? 'dot' : ''}`}>{children}</span>;
}

const sourceTone: Record<string, { tone: BadgeTone; label: string }> = {
    ok: { tone: 'ok', label: 'Read' },
    pending: { tone: 'info', label: 'Reading' },
    blocked: { tone: 'warn', label: 'Blocked' },
    failed: { tone: 'err', label: 'Failed' },
    needs_input: { tone: 'warn', label: 'Needs you' },
};

export function SourceBadge({ status }: { status: string }) {
    const meta = sourceTone[status] ?? { tone: 'neutral' as BadgeTone, label: status };
    return (
        <Badge tone={meta.tone} dot>
            {meta.label}
        </Badge>
    );
}

export function Field({ label, hint, children }: { label: string; hint?: string; children: ReactNode }) {
    return (
        <div className="field">
            <label>{label}</label>
            {children}
            {hint ? <span className="hint">{hint}</span> : null}
        </div>
    );
}

export function Banner({ tone = 'info', title, children }: { tone?: 'info' | 'warn' | 'err' | 'ok'; title?: string; children?: ReactNode }) {
    return (
        <div className={`banner ${tone}`}>
            <div>
                {title ? <strong>{title}</strong> : null}
                {title && children ? <br /> : null}
                {children}
            </div>
        </div>
    );
}

export function Spinner({ dark = false }: { dark?: boolean }) {
    return <span className={`spinner ${dark ? 'dark' : ''}`} aria-hidden="true" />;
}

export function LoadingSteps({ steps, active }: { steps: string[]; active: number }) {
    return (
        <div className="loading-steps">
            {steps.map((step, index) => (
                <div key={step} className={`loading-step ${index < active ? 'done' : ''}`}>
                    <span className={`tick ${index < active ? '' : 'pending'}`}>{index < active ? '✓' : index + 1}</span>
                    {step}
                </div>
            ))}
        </div>
    );
}

export function Empty({ children }: { children: ReactNode }) {
    return <div className="empty">{children}</div>;
}

export function Icon({ name, size = 15 }: { name: keyof typeof icons; size?: number }) {
    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            focusable="false"
        >
            {icons[name]}
        </svg>
    );
}

const icons = {
    arrow: <path d="M5 12h14M13 6l6 6-6 6" />,
    plus: <path d="M12 5v14M5 12h14" />,
    check: <path d="M20 6 9 17l-5-5" />,
    globe: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18M12 3c2.6 2.7 2.6 15.3 0 18M12 3c-2.6 2.7-2.6 15.3 0 18" />
        </>
    ),
    file: <path d="M14 3v5h5M6 3h8l5 5v13H6z" />,
    link: <path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1" />,
    alert: (
        <>
            <path d="M12 3 2 21h20L12 3z" />
            <path d="M12 9v5M12 17.5v.5" />
        </>
    ),
    trash: <path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14" />,
    refresh: <path d="M20 11a8 8 0 1 0-2.3 5.6M20 5v6h-6" />,
    external: <path d="M14 4h6v6M20 4 10 14M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5" />,
    up: <path d="m6 15 6-6 6 6" />,
    down: <path d="m6 9 6 6 6-6" />,
    search: (
        <>
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </>
    ),
    sparkle: <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z" />,
    lock: (
        <>
            <rect x="4" y="10" width="16" height="11" rx="2" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
        </>
    ),
    edit: <path d="M4 20h4l10-10-4-4L4 16v4zM14 6l4 4" />,
};
