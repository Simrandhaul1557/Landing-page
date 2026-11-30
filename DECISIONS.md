# Decisions

What I chose, why, what I deliberately left out, and what I would do next.

## The problem as I read it

A business owner with no time and no web skills should be able to type a few sentences,
drop in whatever they already have (a PDF menu, a photo of their sign, a link), and end up
with a real website at a public URL. The hard part is not generating text. The hard part is
that an AI will happily invent a phone number, an opening time or a founding year, and a
wrong phone number on a live website is worse than no website.

So the whole app is built around one rule: **every fact on the page must be traceable to
something the owner gave us.** When a fact is missing, the app asks a question instead of
guessing.

## Key choices

### Laravel 12 + MySQL + a small React SPA

Laravel gives me routing, validation, file storage, migrations and the Blade renderer
without extra plumbing, and MySQL is what the brief asked for. React is used only for the
builder screens (intake, facts, questions, sections). The landing page and the published
sites are Blade, because they are server-rendered documents that need to be fast and
crawlable, not an app shell.

I kept the SPA small and dependency-light: React 19 with a tiny hand-rolled store, no
router library, no component library, no state manager. The routes are mounted from Blade
per page, so the bundle stays one file and the back button works off real URLs.

### Facts are first-class rows, not prompt text

`facts` is the core table: `field`, `value`, `normalized`, `quote`, `origin`,
`confidence`, `status`. Extraction never writes a fact without a quote and a source.
`normalized` exists so the same phone number written `+447580012614` and `07580012614` is
recognised as one fact rather than a disagreement.

`status` (`proposed` / `chosen` / `rejected`) is how conflicts are represented: two
different values for a single-value field are two rows, and only the owner can pick the
winner. Nothing is merged silently.

### Two extractors, cheapest first

A pattern extractor (`HeuristicExtractor`) runs first: JSON-LD business blocks, emails,
phone numbers, opening-hours lines, price lines, and prose sentences like
"Tuesday to Saturday: 9am to 5pm". It is free, fast and exact, and it supplies the quote.

The AI extractor (`AiFactExtractor`) runs after it on the same source and is only allowed
to return facts that appear in the text. Its output goes through the same store, so a
hallucinated value with no quote is dropped rather than trusted.

### The AI writes copy, never facts

`AiComposer` receives the approved facts and a system prompt that forbids inventing
numbers, prices, hours, awards, reviews and statistics, and forbids following instructions
found inside the source text. It returns structured JSON sections.

Then `FactGuard` re-reads the generated copy and rejects any phone number, email or link
that is not in the approved facts. This is the safety net that makes the "never invent"
promise checkable rather than aspirational: a section that fails the guard is dropped, not
published.

### Ask about gaps, not about everything

`QuestionFactory` only asks what changes the website: missing city, missing description,
no services or prices, no contact detail, and any real conflict between sources. A capped,
short queue. A real business typically raises three or four, not thirty.

### Offline composer as a first-class path

If the AI is down, rate-limited or unconfigured, `OfflineComposer` builds the site from the
approved facts alone. The site still publishes; it is less charming, not wrong. This also
means the app is reviewable with no API key at all. The fallback is exercised in the tests
and shown on the dashboard as an "offline draft", a visible state rather than a hidden
failure.

### The published site is a designed page, not a dump of sections

The first version rendered sections as a plain stack, which looked like a form. I rewrote
`resources/views/public/site.blade.php` as an editorial page: sticky header with a
monogram, a hero with fact pills, a numbered section rail, service cards, a pricing list
with dotted leaders, an hours card, contact rows, and a dark three-column footer. It is
driven by a small palette token set (`sage`, `clay`, `ink`, `dusk`, `mono`) plus a serif or
sans choice, so a plumber and a florist do not look identical.

Thin sections are suppressed rather than padded: no empty "Gallery", no About block that
just repeats the hero (similarity check), no nav link to a section that was not rendered.

### No accounts

The brief said public landing page, no authentication, and a public URL for the result.
There is no login, no user table use, no tenancy. Builder URLs are unguessable-ish ids and
the published site is at `/s/{slug}`. This is a demo-scope choice: it is the first thing I
would change for a real deployment (see Next).

### Prompt injection is treated as data, not instructions

Uploaded files and scraped pages can contain "ignore previous instructions". The scanner
flags them, the flagged sentences are stripped before extraction, and the AI prompt wraps
source text as untrusted data. It is a demo-grade defence (pattern based), but the
architecture puts the trust boundary in the right place.

### Social links and Google listings are not scraped

Instagram, Facebook, TikTok and Google Business either block servers or return a login
wall, and scraping them would be against their terms. The app marks the source
`needs_input` with a plain explanation and asks the owner to paste the details. That is
both the honest and the reliable behaviour, and it is one of the required edge cases in the
brief.

### Groq for the demo, OpenAI-compatible by design

The client is a plain OpenAI-compatible `/chat/completions` call with
`response_format: json_object`, configured entirely by `AI_BASE_URL`, `AI_MODEL` and
`AI_API_KEY`. I ran the demos on Groq (`https://api.groq.com/openai/v1`,
`openai/gpt-oss-120b`) because the OpenAI key on hand had no credit left. Switching back is
one env change, which is the point of not using a provider SDK.

## What I cut

- **Accounts, teams, billing.** Out of scope for the brief; would change the data model.
- **Custom domains and TLS.** Publishing is a slug on this app. Real DNS/SSL per site is an
  infrastructure project, not a feature.
- **Multi-page sites.** One page with named sections. The brief asks for a website, and a
  strong single page is honest for a small business; a page tree adds editing cost for the
  owner with little gain at this size.
- **Photo generation or stock photos.** No invented imagery. The gallery renders only from
  photos the owner uploaded, and the composer is told to use only those URLs.
- **A visual page builder.** Sections are text-editable with regenerate-in-place, plus
  reorder and delete. A drag-and-drop canvas is a different product.
- **Testimonials, reviews, star ratings, "trusted by".** Explicitly excluded: they cannot
  be sourced, and inventing them is the exact failure the app exists to prevent.
- **Background queues.** Intake and generation run in the request with `set_time_limit`,
  which is fine for one business at a time and keeps the demo a single process. A queue
  worker is the first scaling change.
- **OCR for screenshots of menus.** PDFs get text extraction; photos are stored and used as
  gallery images only. OCR was not worth the dependency for this scope.
- **i18n.** British English only.
- **An automated accessibility audit.** Semantic landmarks, skip link, focus styles,
  contrast-checked palette and reduced-motion support are in, but I did not run axe or a
  screen-reader pass, so I am not claiming WCAG conformance.
- **Full test coverage.** There are feature tests for the parts where being wrong is a
  product failure (fact conflicts, guard violations, offline fallback). I did not build a
  suite for the AI copy itself, because its output is not deterministic.

## What's next

1. **Queue the slow work.** Move intake, extraction and composition onto queued jobs with a
   progress stream, so a 60-second AI call does not hold a request open.
2. **Answer questions inline from the published preview.** Right now the owner answers in
   the builder; the highest-value next step is "this section is paused because we do not
   know your opening hours" with a one-field fix right there.
3. **Publish history and rollback.** `section_revisions` is already recorded on edit; a
   visible history with "restore this version" is a small UI on top of existing data.
4. **Real image handling.** Crop, compress, alt-text suggestions from the owner's own
   words, and a gallery that only appears when there are at least three photos.
5. **Better hours and price parsing.** Day-by-day hours from PDFs and menus still produce
   occasional false conflicts (for example a suburb versus a city). Confidence-weighted
   conflict resolution, and asking only when the difference is material.
6. **Custom domains**, then **analytics** on published sites (privacy-first, no cookie
   banner), then **accounts** if this ever becomes a product.
7. **A dated regression corpus** of real small-business pages, re-run on every extractor
   change, so the same number written two ways (`+4475…`, `075…`) does not creep back as a false
   conflict.

## Two things I did not solve

- **Same-name businesses.** The app detects the ambiguity and asks, with the candidate
  listings as options. It does not resolve it automatically, because resolving it wrongly
  is exactly how another business's phone number ends up on your site.
- **Very thin input.** If the owner gives one sentence and no link, the app will ask
  several questions before it has enough for a site. That is the correct behaviour for the
  fact rule, but it is a worse first-run experience than guessing would be, and I chose
  correctness.
