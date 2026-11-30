@php
    $theme = $site->themeValue();
    $ready = $site->sections->where('status', 'ready')->sortBy('position')->values();
    $hidden = $site->sections->where('status', 'needs_input')->count();
    $hero = $ready->firstWhere('type', 'hero');
    $contact = $ready->firstWhere('type', 'contact');
    $contactItems = collect($contact?->items ?? []);
    $phone = $contactItems->firstWhere('label', 'Phone');
    $email = $contactItems->firstWhere('label', 'Email');
    $address = $contactItems->firstWhere('label', 'Address');
    $tagline = $hero?->subheading ?: ($site->meta['tagline'] ?? null);
    $title = $site->business->name.($site->business->city ? ', '.$site->business->city : '');
    $description = \Illuminate\Support\Str::limit(strip_tags((string) ($hero?->body ?: $tagline ?: $title)), 160);
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><rect width=%22100%22 height=%22100%22 rx=%2224%22 fill=%22{{ urlencode($theme['accent']) }}%22/><text x=%2250%22 y=%2268%22 font-size=%2252%22 text-anchor=%22middle%22 fill=%22white%22 font-family=%22Georgia%22>{{ urlencode(mb_substr($site->business->name, 0, 1)) }}</text></svg>">
    <style>
        :root {
            --accent: {{ $theme['accent'] }};
            --paper: {{ $theme['paper'] }};
            --ink: {{ $theme['ink'] }};
            --muted: color-mix(in srgb, var(--ink) 62%, transparent);
            --line: color-mix(in srgb, var(--ink) 12%, transparent);
            --tint: color-mix(in srgb, var(--accent) 10%, var(--paper));
            --serif: "Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif;
            --sans: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            --head: {{ $theme['font'] === 'serif' ? 'var(--serif)' : 'var(--sans)' }};
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: var(--sans);
            font-size: 17px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--accent); text-decoration-thickness: 1px; text-underline-offset: 3px; }
        a:focus-visible, button:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
        .wrap { width: min(1080px, calc(100% - 48px)); margin: 0 auto; }
        .preview-bar {
            background: #18181b; color: #f4f4f5; font-size: 13px; padding: 10px 16px;
            display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; align-items: center;
            font-family: var(--sans);
        }
        .preview-bar strong { color: #fff; }
        .preview-bar a { color: #a5b4fc; }
        header.site {
            position: sticky; top: 0; z-index: 20;
            backdrop-filter: blur(10px);
            background: color-mix(in srgb, var(--paper) 86%, transparent);
            border-bottom: 1px solid var(--line);
        }
        header.site .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 0; }
        .brand { font-family: var(--head); font-weight: 600; font-size: 20px; letter-spacing: -0.01em; color: var(--ink); text-decoration: none; }
        .brand small { display: block; font-family: var(--sans); font-size: 12px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); font-weight: 500; }
        .nav-links { display: flex; gap: 22px; align-items: center; font-size: 15px; }
        .nav-links a { color: var(--ink); text-decoration: none; opacity: 0.82; }
        .nav-links a:hover { opacity: 1; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 22px; border-radius: 999px;
            background: var(--accent); color: #fff; text-decoration: none;
            font-weight: 600; font-size: 15px; border: 1px solid transparent;
            transition: transform 150ms ease, filter 150ms ease;
        }
        .btn:hover { transform: translateY(-1px); filter: brightness(1.06); }
        .btn.ghost { background: transparent; color: var(--ink); border-color: var(--line); }
        .hero { padding: clamp(56px, 9vw, 108px) 0 clamp(48px, 7vw, 84px); position: relative; overflow: hidden; }
        .hero::after {
            content: ""; position: absolute; inset: auto -10% -40% 40%; height: 460px;
            background: radial-gradient(closest-side, color-mix(in srgb, var(--accent) 18%, transparent), transparent 72%);
            pointer-events: none;
        }
        .hero .eyebrow { font-size: 12px; letter-spacing: 0.16em; text-transform: uppercase; color: var(--accent); font-weight: 600; }
        h1 { font-family: var(--head); font-size: clamp(40px, 7vw, 76px); line-height: 1.03; letter-spacing: -0.03em; margin: 14px 0 18px; max-width: 18ch; }
        .hero .lede { font-size: clamp(18px, 2.2vw, 22px); color: var(--muted); max-width: 54ch; }
        .hero .body { margin-top: 20px; max-width: 58ch; color: var(--muted); }
        .pills { display: flex; flex-wrap: wrap; gap: 10px; margin: 26px 0 30px; }
        .pill { border: 1px solid var(--line); border-radius: 999px; padding: 7px 14px; font-size: 14px; background: color-mix(in srgb, #fff 55%, transparent); }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; }
        .section { padding: clamp(44px, 6vw, 78px) 0; border-top: 1px solid var(--line); }
        .section.alt { background: var(--tint); }
        .section h2 { font-family: var(--head); font-size: clamp(28px, 4vw, 42px); line-height: 1.12; letter-spacing: -0.02em; margin: 0 0 10px; }
        .section .sub { color: var(--muted); margin: 0 0 26px; max-width: 60ch; }
        .prose { max-width: 66ch; font-size: 18px; }
        .grid { display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
        .card {
            background: color-mix(in srgb, #fff 70%, var(--paper));
            border: 1px solid var(--line); border-radius: 18px; padding: 22px;
        }
        .card h3 { font-family: var(--head); margin: 0 0 6px; font-size: 20px; letter-spacing: -0.01em; }
        .card p { margin: 0; color: var(--muted); font-size: 15px; }
        .card .price { display: inline-block; margin-top: 12px; font-weight: 600; color: var(--accent); }
        .price-list { display: grid; gap: 0; border-top: 1px solid var(--line); max-width: 720px; }
        .price-row { display: flex; justify-content: space-between; gap: 20px; padding: 14px 2px; border-bottom: 1px solid var(--line); }
        .price-row .name { font-weight: 500; }
        .price-row .amount { font-variant-numeric: tabular-nums; color: var(--accent); font-weight: 600; }
        .gallery { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
        .gallery figure { margin: 0; border-radius: 16px; overflow: hidden; border: 1px solid var(--line); background: #fff; }
        .gallery img { width: 100%; height: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }
        .hours { max-width: 560px; display: grid; gap: 0; }
        .hours div { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--line); }
        .contact-grid { display: grid; gap: 24px; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); align-items: start; }
        .contact-list { display: grid; gap: 14px; }
        .contact-list .row { display: grid; gap: 2px; }
        .contact-list .label { font-size: 12px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
        .contact-list .value { font-size: 17px; overflow-wrap: anywhere; }
        footer.site { padding: 40px 0 56px; border-top: 1px solid var(--line); color: var(--muted); font-size: 14px; }
        footer.site .wrap { display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; align-items: center; }
        footer.site nav { display: flex; gap: 16px; flex-wrap: wrap; }
        .hidden-note { background: #fef3c7; color: #78350f; padding: 10px 16px; font-size: 13px; text-align: center; }
        @media (max-width: 720px) {
            .nav-links { display: none; }
            .hero::after { display: none; }
        }
    </style>
</head>
<body>
@if ($isPreview)
    <div class="preview-bar">
        <strong>Preview</strong>
        <span>This is a draft. Nothing here is public yet.</span>
        @if ($hidden > 0)
            <span>{{ $hidden }} section{{ $hidden === 1 ? ' is' : 's are' }} hidden until you add the missing details.</span>
        @endif
        <a href="{{ url('/sites/'.$site->id) }}">Back to the editor</a>
    </div>
@endif

<header class="site">
    <div class="wrap">
        <a class="brand" href="#top">
            {{ $site->business->name }}
            @if ($site->business->city)
                <small>{{ $site->business->city }}</small>
            @endif
        </a>
        <nav class="nav-links" aria-label="Sections">
            @foreach ($ready as $section)
                @if (in_array($section->type, ['about', 'services', 'pricing', 'gallery', 'hours', 'contact'], true))
                    <a href="#{{ $section->type }}">{{ $section->heading ?: ucfirst($section->type) }}</a>
                @endif
            @endforeach
        </nav>
        @if ($phone)
            <a class="btn" href="{{ $phone['href'] ?? ('tel:'.preg_replace('/[^\d+]/', '', $phone['value'])) }}">Call {{ $phone['value'] }}</a>
        @elseif ($email)
            <a class="btn" href="{{ $email['href'] ?? ('mailto:'.$email['value']) }}">Email us</a>
        @endif
    </div>
</header>

<main id="top">
    @if ($hero)
        <section class="hero">
            <div class="wrap">
                @if ($site->business->city)
                    <p class="eyebrow">{{ $site->business->city }}</p>
                @endif
                <h1>{{ $hero->heading ?: $site->business->name }}</h1>
                @if ($hero->subheading)
                    <p class="lede">{{ $hero->subheading }}</p>
                @endif
                @if ($hero->body)
                    <p class="body">{!! nl2br(e($hero->body)) !!}</p>
                @endif
                @if (! empty($hero->items))
                    <div class="pills">
                        @foreach ($hero->items as $item)
                            @if (! empty($item['label']))
                                <span class="pill">{{ $item['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif
                <div class="actions">
                    @if ($phone)
                        <a class="btn" href="{{ $phone['href'] ?? ('tel:'.preg_replace('/[^\d+]/', '', $phone['value'])) }}">Call {{ $phone['value'] }}</a>
                    @endif
                    @if ($email)
                        <a class="btn ghost" href="{{ $email['href'] ?? ('mailto:'.$email['value']) }}">Send an email</a>
                    @endif
                    @if ($address)
                        <a class="btn ghost" href="#contact">Find us</a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @foreach ($ready as $index => $section)
        @continue(in_array($section->type, ['hero', 'footer'], true))
        <section class="section {{ $loop->index % 2 === 0 ? 'alt' : '' }}" id="{{ $section->type }}">
            <div class="wrap">
                @if ($section->heading)
                    <h2>{{ $section->heading }}</h2>
                @endif
                @if ($section->subheading)
                    <p class="sub">{{ $section->subheading }}</p>
                @endif

                @if ($section->type === 'about')
                    @if ($section->body)
                        <div class="prose">{!! nl2br(e($section->body)) !!}</div>
                    @endif
                @elseif ($section->type === 'services')
                    <div class="grid">
                        @foreach ($section->items as $item)
                            <article class="card">
                                <h3>{{ $item['name'] ?? 'Service' }}</h3>
                                @if (! empty($item['detail']))
                                    <p>{{ $item['detail'] }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @elseif ($section->type === 'pricing')
                    <div class="price-list">
                        @foreach ($section->items as $item)
                            <div class="price-row">
                                <span class="name">{{ $item['name'] ?? '' }}</span>
                                <span class="amount">{{ $item['price'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($section->type === 'gallery')
                    <div class="gallery">
                        @foreach ($section->items as $item)
                            @if (! empty($item['url']))
                                <figure><img src="{{ $item['url'] }}" alt="{{ $item['alt'] ?? $site->business->name }}" loading="lazy"></figure>
                            @endif
                        @endforeach
                    </div>
                @elseif ($section->type === 'hours')
                    <div class="hours">
                        @foreach ($section->items as $item)
                            <div><span>{{ $item['text'] ?? ($item['label'] ?? '') }}</span></div>
                        @endforeach
                    </div>
                @elseif ($section->type === 'contact')
                    <div class="contact-grid">
                        <div class="contact-list">
                            @foreach ($section->items as $item)
                                <div class="row">
                                    <span class="label">{{ $item['label'] ?? '' }}</span>
                                    @if (! empty($item['href']))
                                        <a class="value" href="{{ $item['href'] }}">{{ $item['value'] ?? $item['href'] }}</a>
                                    @else
                                        <span class="value">{{ $item['value'] ?? '' }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if ($section->body)
                            <div class="prose">{!! nl2br(e($section->body)) !!}</div>
                        @endif
                    </div>
                @else
                    @if ($section->body)
                        <div class="prose">{!! nl2br(e($section->body)) !!}</div>
                    @endif
                @endif
            </div>
        </section>
    @endforeach
</main>

<footer class="site">
    <div class="wrap">
        <div>
            <strong>{{ $site->business->name }}</strong>
            @if ($site->business->city)
                · {{ $site->business->city }}
            @endif
            <br>
            <span>&copy; {{ now()->year }} {{ $site->business->name }}</span>
        </div>
        <nav aria-label="Contact links">
            @if ($phone)
                <a href="{{ $phone['href'] ?? ('tel:'.preg_replace('/[^\d+]/', '', $phone['value'])) }}">{{ $phone['value'] }}</a>
            @endif
            @if ($email)
                <a href="{{ $email['href'] ?? ('mailto:'.$email['value']) }}">{{ $email['value'] }}</a>
            @endif
            @foreach (($ready->firstWhere('type', 'footer')?->items ?? []) as $item)
                @if (! empty($item['href']))
                    <a href="{{ $item['href'] }}" rel="noopener">{{ $item['label'] ?? 'Link' }}</a>
                @endif
            @endforeach
        </nav>
    </div>
</footer>
</body>
</html>
