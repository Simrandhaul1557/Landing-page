# AI Builds My Website

An owner types what their business is, drops in a PDF or a link, and gets a real website at a
public URL. The catch is the whole point: **the app is not allowed to invent facts.** Every
phone number, price, opening time and claim on the published page traces back to something the
owner gave it. When something is missing, it asks.

Laravel 12 + MySQL + a small React SPA for the builder. No accounts.

## What it does

1. **Intake.** The owner types a description, optionally adds a website, a Google listing, social
   links, a PDF or photos.
2. **Reading.** Each source is fetched and reduced to text. PDFs are parsed, photos are kept as
   gallery images, and scraped text is checked for prompt-injection attempts.
3. **Facts, with quotes.** A pattern extractor pulls emails, phones, hours, prices and services out
   of the text; then an AI extractor proposes more. Anything without a quote from the source is
   dropped.
4. **Questions, not guesses.** Gaps that would change the page (no city, no description, no
   contact, sources that disagree) become a short queue of questions with options.
5. **Compose, guard, publish.** The AI writes the copy from the approved facts only. A guard
   re-reads that copy and rejects any phone number, email or link that is not in the facts. Then
   the site publishes at `/s/{slug}`, and every section stays editable and regenerable in place.

## No invented facts, enforced in four places

| Layer | What it does |
| --- | --- |
| `HeuristicExtractor` | Only writes a fact with a `quote` from the source text. |
| `AiFactExtractor` | AI proposals must appear in the source, otherwise discarded. |
| `QuestionFactory` | Conflicting values for a single-value field become a question with the candidates as options. Nothing is merged silently. |
| `FactGuard` | Post-generation check: any phone, email or link in the copy that is not an approved fact drops the section. |

Out of scope by rule: testimonials, star ratings, "trusted by" claims, invented metrics, and
stock photos. The gallery only ever renders photos the owner uploaded.

## Stack

- PHP 8.2+ (tested on 8.4), Laravel 12, MySQL 8 / MariaDB 10.6+
- React 19 + Vite 7 for the builder screens only; the landing page and published sites are Blade
- `smalot/pdfparser` for PDFs, nothing else: no provider SDK, no component library, no state library

## Quick start

```bash
composer install
cp .env.example .env

# create the database first, e.g.
#   mysql -e "create database buildmywebsite character set utf8mb4"
# then set DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env

php artisan key:generate
php artisan migrate
php artisan storage:link

npm ci
npm run build

php artisan serve
```

Open http://localhost:8000. With no AI key the app still works: it builds a fact-only draft
(`offline` mode), so the whole flow can be reviewed before spending anything.

## Configuration

| Variable | Purpose |
| --- | --- |
| `AI_DRIVER` | `auto` (default) uses the API when a key exists, `offline` forces fact-only drafts. |
| `AI_BASE_URL` | Any OpenAI-compatible base URL. |
| `AI_API_KEY` | Provider key. Never committed; `.env` is git-ignored. |
| `AI_MODEL` | Model name for that provider. |
| `AI_TIMEOUT` | Per-request timeout in seconds. |
| `BRAVE_SEARCH_API_KEY` | Optional. Without it, web research uses DuckDuckGo's HTML endpoint. |

The client is a plain `/chat/completions` call with `response_format: json_object` rather than a
provider SDK, so switching provider is an env change. Groq's free tier, for example:

```dotenv
AI_DRIVER=auto
AI_BASE_URL=https://api.groq.com/openai/v1
AI_MODEL=openai/gpt-oss-120b
AI_API_KEY=gsk_...
```

OpenAI works with `AI_BASE_URL=https://api.openai.com/v1` and any chat model that supports JSON
mode.

## How the pieces fit

```
IntakeService ──► UrlFetcher / PdfText / PromptInjectionScanner
      │
      ├──► HeuristicExtractor ─┐
      └──► AiFactExtractor ────┤──► FactStore (facts with quotes)
                               │
                               ├──► QuestionFactory ──► questions for the owner
                               │
                               └──► SiteBuilder ──► AiComposer ──► FactGuard
                                                        │
                                                  OfflineComposer (fallback)
                                                        │
                                              site_sections ──► Blade renderer
```

`SiteBuilder` picks AI or offline automatically, records every attempt in `ai_runs`, and keeps the
previous draft if generation fails.

## Routes

| Route | What it is |
| --- | --- |
| `/` | Public landing page |
| `/start`, `/dashboard`, `/business/{id}`, `/sites/{id}` | Builder SPA |
| `/s/{slug}` | Published site |
| `/preview/{site}` | Draft preview |
| `/api/*` | JSON used by the SPA (intake, research, facts, questions, sections, publish) |

## Project layout

| Path | Contents |
| --- | --- |
| `app/Services/Ingest` | URL fetching, HTML to text, PDF text, injection scanning |
| `app/Services/Facts` | Heuristic extraction, fact store, question factory |
| `app/Services/AI` | OpenAI-compatible client, fact extractor, composer |
| `app/Services/Sites` | Site builder, offline composer, fact guard, section writer |
| `app/Services/Intake` | Orchestrates sources into facts and questions |
| `resources/views/public/site.blade.php` | The published site renderer and its palette themes |
| `resources/js` | React builder |
| `database/migrations/2026_11_29_000001_create_builder_tables.php` | The eight builder tables |

## Tests

```bash
php artisan test
```

The tests cover the parts where being wrong is a product failure: conflicting facts needing an
owner decision, the guard dropping unsourced contact details, offline fallback, and publishing
only ready sections. They do not test the AI's copy, which is not deterministic.

## Known limits

- Builder URLs are not authenticated (the brief asked for none). This is a demo, not a service.
- Publishing is a slug on this app: no custom domains, no TLS per site.
- Same-name businesses are detected and asked about, never resolved automatically.
- Very thin input means several questions before there is enough to build from. That is the fact
  rule working, but it is a slower first minute than guessing.
- Scraped hours and addresses can raise a false conflict (a suburb versus a city, `ENG` versus
  `England`); the owner settles it in one click.

See [DECISIONS.md](DECISIONS.md) for the choices, what was cut, and what comes next.
