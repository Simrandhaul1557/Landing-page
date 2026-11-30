<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title>AI Builds My Website — a real website, from what is actually true</title>
<meta name="description" content="Describe your business, drop in a price list and a few links. AI reads it all, asks about anything unclear, and builds a website you can edit and publish. No account needed.">
<link rel="stylesheet" href="/landing.css">
</head>
<body>

<div class="nav-wrap">
    <nav class="nav" id="nav">
        <a class="brand" href="/">
            <span class="mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="url(#lg)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <defs>
                        <linearGradient id="lg" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#ff9a6b" />
                            <stop offset="1" stop-color="#ffc46b" />
                        </linearGradient>
                    </defs>
                    <path d="M6 16 12 6l6 10" />
                    <circle cx="12" cy="18.5" r="1.2" fill="#ffc46b" stroke="none" />
                </svg>
            </span>
            <span class="brand-name">AI Builds My Website</span>
        </a>

        <ul class="nav-links">
            <li><a href="#features">Why it is honest</a></li>
            <li><a href="#how">How it works</a></li>
            <li><a href="#questions">Questions</a></li>
        </ul>

        <div class="nav-actions">
            <a class="btn ghost sm" href="/dashboard">My websites</a>
            <a class="btn primary sm" href="/start">Get started</a>
            <button class="nav-toggle" id="navToggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="sheet">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        <div class="sheet" id="sheet">
            <a href="#features">Why it is honest</a>
            <a href="#how">How it works</a>
            <a href="#questions">Questions</a>
            <a href="/dashboard">My websites</a>
        </div>
    </nav>
</div>

<main>
    <!-- Hero -->
    <section class="hero">
        <div class="aurora" aria-hidden="true"><span class="a"></span><span class="b"></span><span class="c"></span></div>
        <div class="grid-lines" aria-hidden="true"></div>
        <div class="noise" aria-hidden="true"></div>

        <div class="wrap">
            <div class="hero-inner">
                <a class="badge-pill depth" href="/start">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/></svg>
                    No account · no card
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>

                <h1>A website that only says <span class="text-gradient">what is true</span></h1>

                <p class="lede">
                    Describe your business in a few lines, drop in a price list or a menu, paste your links.
                    We read all of it, search the web, ask you about anything that does not add up, then build
                    a site you can edit and publish.
                </p>

                <div class="hero-actions">
                    <a class="btn primary lg" href="/start">
                        Get started
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a class="btn secondary lg depth" href="#how">See how it works</a>
                </div>

                <p class="hero-note">About a minute of your time. Nothing is published until you press publish.</p>
            </div>

            <!-- Product mock: the editor, with the customer's site in the middle -->
            <div class="mock-stage">
                <div class="mock-glow" aria-hidden="true"></div>
                <span class="mock-example">Example</span>

                <div class="mock">
                    <aside class="mock-side">
                        <div class="head">
                            <span class="mark" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="#ffc46b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16 12 6l6 10" /></svg>
                            </span>
                            Rosewood Bakery
                        </div>
                        <p class="mock-label">Sections</p>
                        <div class="mock-item active"><span class="dot"></span>Hero<span class="state ready">Ready</span></div>
                        <div class="mock-item"><span class="dot"></span>About<span class="state ready">Ready</span></div>
                        <div class="mock-item"><span class="dot"></span>Prices<span class="state ready">Ready</span></div>
                        <div class="mock-item"><span class="dot"></span>Opening hours<span class="state ready">Ready</span></div>
                        <div class="mock-item"><span class="dot"></span>Contact<span class="state">Needs you</span></div>
                        <p class="mock-label">Sources</p>
                        <div class="mock-item"><span class="dot"></span>price-list.pdf</div>
                        <div class="mock-item"><span class="dot"></span>Notes you typed</div>
                        <div class="mock-item"><span class="dot"></span>Web search</div>
                    </aside>

                    <div class="mock-main">
                        <div class="mock-bar">
                            <div class="row">
                                <span class="dots"><i></i><i></i><i></i></span>
                                <span class="url">/preview/1</span>
                            </div>
                            <span class="chip">Draft</span>
                        </div>
                        <div class="mock-stage-scroll">
                            <article class="site-page">
                                <p class="site-kicker">Bakery · Leeds</p>
                                <h3>Rosewood Bakery</h3>
                                <p class="site-lede">Sourdough baked fresh Tuesday to Saturday, a short walk from Kirkstall Road.</p>
                                <div class="site-photos"><span></span><span></span><span></span></div>
                                <div class="site-facts">
                                    <span>Mon–Fri 7:00–16:00</span>
                                    <span>0113 496 0123</span>
                                    <span>Sourdough £4.50</span>
                                </div>
                                <p class="site-note">Every line here came from a file, a link or an answer.</p>
                            </article>
                        </div>
                    </div>

                    <aside class="mock-panel">
                        <div class="panel-title"><b>Facts</b><span>8 with receipts</span></div>
                        <div class="fact-chip">
                            <div class="k">Phone</div>
                            <div class="v">0113 496 0123</div>
                            <div class="q">“Phone 0113 496 0123.”</div>
                        </div>
                        <div class="fact-chip">
                            <div class="k">Price</div>
                            <div class="v">Sourdough — £4.50</div>
                            <div class="q">“Sourdough loaf £4.50”</div>
                        </div>
                        <div class="ask-card">
                            <div class="tag">Question · email</div>
                            <p>What email should customers use? We found none in your sources.</p>
                            <div class="ask-option"><span>hello@…</span><span class="note">your answer</span></div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>

        <div class="bring">
            <div class="wrap">
                <p class="bring-cap">Bring whatever you already have</p>
                <div class="marquee">
                    <div class="marquee-track">
                        <span><i></i>A typed prompt</span>
                        <span><i></i>Price list PDF</span>
                        <span><i></i>Photos from your phone</span>
                        <span><i></i>Instagram link</span>
                        <span><i></i>Google Business listing</span>
                        <span><i></i>A menu</span>
                        <span><i></i>Handwritten notes</span>
                        <span><i></i>A spreadsheet export</span>
                        <span><i></i>A typed prompt</span>
                        <span><i></i>Price list PDF</span>
                        <span><i></i>Photos from your phone</span>
                        <span><i></i>Instagram link</span>
                        <span><i></i>Google Business listing</span>
                        <span><i></i>A menu</span>
                        <span><i></i>Handwritten notes</span>
                        <span><i></i>A spreadsheet export</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features bento -->
    <section class="band" id="features">
        <div class="wrap">
            <div class="band-head reveal">
                <p class="eyebrow">Everything in one place</p>
                <h2>Built for businesses with no brand document</h2>
                <p>Most owners have a price list, a phone full of photos and a rough idea of what to say. That is the input.</p>
            </div>

            <div class="bento">
                <article class="bento-card span-2 reveal">
                    <div class="bento-visual">
                        <div class="doc">
                            <div class="doc-head"><span class="file">price-list.pdf</span><span>· 2 pages read</span></div>
                            <span class="mark-line" style="width: 88%"></span>
                            <span class="mark-line hot" style="width: 64%"></span>
                            <span class="mark-line" style="width: 78%"></span>
                            <span class="mark-line short"></span>
                            <div class="doc-quote">
                                “Sourdough loaf <b>£4.50</b> · Focaccia <b>£3.20</b>”
                                <span class="from">Kept as the quote behind the price</span>
                            </div>
                        </div>
                    </div>
                    <div class="bento-copy">
                        <h3>Every fact keeps its receipt</h3>
                        <p>Each phone number, price and opening time is stored with the exact sentence it came from.</p>
                    </div>
                </article>

                <article class="bento-card reveal">
                    <div class="bento-visual">
                        <div class="conflict">
                            <p class="label">Question · phone</p>
                            <div class="conflict-row">
                                <span class="num">0113 496 0123</span>
                                <span class="src">price-list.pdf</span>
                            </div>
                            <div class="conflict-row">
                                <span class="num">0113 496 0999</span>
                                <span class="src">Facebook page</span>
                            </div>
                            <p class="q">Which is right? <b>You choose.</b></p>
                        </div>
                    </div>
                    <div class="bento-copy">
                        <h3>Disagreements are questions</h3>
                        <p>Two phone numbers? We ask which one is current instead of picking one.</p>
                    </div>
                </article>

                <article class="bento-card reveal">
                    <div class="bento-visual">
                        <div class="sources-visual">
                            <div class="source-row"><span class="name">price-list.pdf</span><span class="status ok">Read</span></div>
                            <div class="source-row"><span class="name">instagram.com/rosewood</span><span class="status warn">Blocked</span></div>
                            <div class="source-row"><span class="name">Google listing</span><span class="status warn">Needs you</span></div>
                            <div class="source-row"><span class="name">Web search · Leeds</span><span class="status ok">Read</span></div>
                        </div>
                    </div>
                    <div class="bento-copy">
                        <h3>Stuck pages are admitted</h3>
                        <p>Instagram and Google block readers, so we say so and ask you instead.</p>
                    </div>
                </article>

                <article class="bento-card span-2 reveal">
                    <div class="bento-visual">
                        <div class="pipe">
                            <div class="prompt-bubble">
                                <b>Your prompt</b>
                                I run a bakery in Leeds. Sourdough Tue–Sat. Open 7am to 4pm. Loaf £4.50.
                            </div>
                            <span class="pipe-arrow" aria-hidden="true">→</span>
                            <div class="mini-site">
                                <p class="k">Bakery · Leeds</p>
                                <h4>Rosewood Bakery</h4>
                                <div class="lines">
                                    <span style="width: 92%"></span>
                                    <span style="width: 76%"></span>
                                    <span class="hot"></span>
                                    <span style="width: 54%"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bento-copy">
                        <h3>One prompt is enough to start</h3>
                        <p>Everything the prompt says in plain English becomes a fact, then a section.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="band" id="how" style="border-top: 1px solid var(--line)">
        <div class="wrap">
            <div class="band-head reveal">
                <p class="eyebrow">How it works</p>
                <h2>Three steps, and only one of them is yours</h2>
            </div>

            <ol class="steps-wrap">
                <div class="steps-line" aria-hidden="true"></div>
                <li class="step reveal">
                    <span class="n">1</span>
                    <div>
                        <h3>Say what you do</h3>
                        <p>One prompt box, files if you have them, links if you want. A PDF menu, a shopfront photo, a paragraph of notes.</p>
                    </div>
                </li>
                <li class="step reveal">
                    <span class="n">2</span>
                    <div>
                        <h3>We read, then we check</h3>
                        <p>Files are read word for word, links are opened, the web is searched. Anything unclear becomes a short question.</p>
                    </div>
                </li>
                <li class="step reveal">
                    <span class="n">3</span>
                    <div>
                        <h3>Edit it, then publish it</h3>
                        <p>Change the wording, regenerate one section, swap the palette. Publish and share a public address.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <!-- The one rule -->
    <section class="band rule">
        <div class="wrap">
            <div class="rule-grid">
                <div class="reveal">
                    <p class="eyebrow" style="font-size: 13px; font-weight: 500; color: var(--accent);">The one rule</p>
                    <h2 style="margin-top: 12px">It never invents a fact about your business.</h2>
                    <p>
                        AI is good at sounding confident and bad at knowing your opening hours. So the writing is fenced in:
                        copy is generated only from facts that came out of your files, your links or your own answers.
                        Anything the model makes up is caught before it reaches the page.
                    </p>
                    <blockquote>“Never invent facts. If unsure, ask the user.”</blockquote>
                </div>

                <div class="guard reveal">
                    <div class="bar"><b>Fact check</b><span>before publishing</span></div>
                    <div class="guard-row">
                        <span class="check">✓</span>
                        <span class="txt"><b>0113 496 0123</b> — found in price-list.pdf</span>
                        <span class="src">kept</span>
                    </div>
                    <div class="guard-row">
                        <span class="check">✓</span>
                        <span class="txt"><b>Sourdough £4.50</b> — quoted from the price list</span>
                        <span class="src">kept</span>
                    </div>
                    <div class="guard-row">
                        <span class="check no">✕</span>
                        <span class="txt"><b>0800 999 0000</b> — not in any source</span>
                        <span class="src">removed</span>
                    </div>
                    <div class="guard-row">
                        <span class="check no">✕</span>
                        <span class="txt"><b>“Since 1987”</b> — nothing backs this up</span>
                        <span class="src">removed</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="band" id="questions">
        <div class="wrap">
            <div class="band-head reveal">
                <p class="eyebrow">Questions, answered</p>
                <h2>The things owners ask first</h2>
            </div>

            <div class="faq">
                <details open>
                    <summary>Do I need an account?<span class="plus">+</span></summary>
                    <p class="answer">
                        No. Press get started, describe your business, and the site is built. There is no sign-up,
                        no password and no card. Your websites live in the workspace you can open at any time.
                    </p>
                </details>
                <details>
                    <summary>What can I upload?<span class="plus">+</span></summary>
                    <p class="answer">
                        Up to ten files at a time: PDFs such as a menu or price list, images (JPG, PNG, WEBP, GIF),
                        plain text and CSV. A PDF price list or a photo of your printed menu is the best possible start.
                    </p>
                </details>
                <details>
                    <summary>How do you stop it making things up?<span class="plus">+</span></summary>
                    <p class="answer">
                        Every fact is stored with the sentence it came from, and copy is written only from approved facts.
                        When two sources disagree — say, two phone numbers — that field is left off the site until you
                        choose the right value. Numbers, emails and opening times that are not in your facts are flagged
                        in the editor before publishing.
                    </p>
                </details>
                <details>
                    <summary>What if a link cannot be read?<span class="plus">+</span></summary>
                    <p class="answer">
                        Instagram, Facebook and Google Business listings often block automated readers. Instead of
                        pretending, that source is marked blocked or “needs you”, and the missing details become a
                        question with an answer box.
                    </p>
                </details>
                <details>
                    <summary>What happens if the AI is unavailable?<span class="plus">+</span></summary>
                    <p class="answer">
                        The site still gets built. Sections are assembled word for word from your approved facts, the
                        editor tells you which kind of draft you are looking at, and you can rebuild later.
                    </p>
                </details>
                <details>
                    <summary>Where is my data stored?<span class="plus">+</span></summary>
                    <p class="answer">
                        In MySQL: your inputs, uploaded files, extracted facts with quotes, questions, drafts and the
                        published site. Publishing is a deliberate step, and you can unpublish at any time.
                    </p>
                </details>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="band tight">
        <div class="wrap">
            <div class="cta">
                <div class="aurora" aria-hidden="true"><span class="a"></span><span class="c"></span></div>
                <div class="cta-inner">
                    <h2>Your website is one prompt away</h2>
                    <p>Start with your business name and a sentence about what you do. No account, no card, nothing published until you say so.</p>
                    <a class="btn primary lg" href="/start">
                        Get started
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="site">
    <div class="wrap">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand" href="/">
                    <span class="mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#ffc46b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16 12 6l6 10" /></svg>
                    </span>
                    <span class="brand-name">AI Builds My Website</span>
                </a>
                <p>Facts in, website out. Built with Laravel, MySQL and React.</p>
            </div>

            <div class="footer-col">
                <h4>Product</h4>
                <ul>
                    <li><a href="/start">Get started</a></li>
                    <li><a href="/dashboard">My websites</a></li>
                    <li><a href="#features">Why it is honest</a></li>
                    <li><a href="#how">How it works</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Bring</h4>
                <ul>
                    <li><a href="/start">A written prompt</a></li>
                    <li><a href="/start">PDFs and photos</a></li>
                    <li><a href="/start">Links and socials</a></li>
                    <li><a href="/start">Answers to questions</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Help</h4>
                <ul>
                    <li><a href="#questions">Questions</a></li>
                    <li><a href="/dashboard">Your drafts</a></li>
                    <li><a href="/s/rosewood-bakery-leeds">A published example</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-legal">
            <span>© {{ date('Y') }} AI Builds My Website</span>
            <span>Nothing is published until you press publish.</span>
        </div>
    </div>
</footer>

<script>
    (function () {
        var nav = document.getElementById('nav');
        var toggle = document.getElementById('navToggle');
        var sheet = document.getElementById('sheet');

        function onScroll() {
            nav.classList.toggle('scrolled', window.scrollY > 12);
        }
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        if (toggle && sheet) {
            toggle.addEventListener('click', function () {
                var open = sheet.classList.toggle('open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                nav.classList.toggle('scrolled', open || window.scrollY > 12);
            });
            sheet.addEventListener('click', function (event) {
                if (event.target.tagName === 'A') {
                    sheet.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var items = document.querySelectorAll('.reveal');
        if (reduced || !('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('in'); });
            return;
        }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -10% 0px' });
        items.forEach(function (el) { observer.observe(el); });
    })();
</script>

</body>
</html>
