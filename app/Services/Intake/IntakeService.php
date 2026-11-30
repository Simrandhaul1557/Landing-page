<?php

namespace App\Services\Intake;

use App\Models\Business;
use App\Models\Question;
use App\Models\Source;
use App\Models\SourceFile;
use App\Services\AI\AiFactExtractor;
use App\Services\Facts\FactStore;
use App\Services\Facts\HeuristicExtractor;
use App\Services\Facts\QuestionFactory;
use App\Services\Ingest\PdfText;
use App\Services\Ingest\PromptInjectionScanner;
use App\Services\Ingest\UrlFetcher;
use App\Services\Search\SearchUnavailable;
use App\Services\Search\WebSearchService;
use App\Support\Text;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class IntakeService
{
    public function __construct(
        private readonly UrlFetcher $fetcher,
        private readonly PdfText $pdf,
        private readonly WebSearchService $search,
        private readonly HeuristicExtractor $heuristics,
        private readonly AiFactExtractor $aiFacts,
        private readonly FactStore $store,
        private readonly QuestionFactory $questions,
        private readonly PromptInjectionScanner $scanner,
    ) {}

    /**
     * @param  array{name: string, city?: ?string, website?: ?string, google_url?: ?string, socials?: array, notes?: ?string}  $input
     * @param  array<int, UploadedFile>  $uploads
     */
    public function create(array $input, array $uploads = []): Business
    {
        $business = Business::create([
            'name' => trim($input['name']),
            'city' => filled($input['city'] ?? null) ? trim((string) $input['city']) : null,
            'website' => filled($input['website'] ?? null) ? $this->fetcher->normalizeUrl((string) $input['website']) : null,
            'google_url' => filled($input['google_url'] ?? null) ? trim((string) $input['google_url']) : null,
            'socials' => $this->cleanSocials($input['socials'] ?? []),
            'status' => 'intake',
        ]);

        if (filled($input['notes'] ?? null)) {
            $this->addNotes($business, (string) $input['notes']);
        }

        foreach ((array) $business->socials as $social) {
            $this->addUrl($business, $social, 'social');
        }

        if ($business->website) {
            $this->addUrl($business, $business->website, 'website');
        }

        if ($business->google_url) {
            $this->addGoogle($business, $business->google_url);
        }

        foreach ($uploads as $file) {
            $this->addFile($business, $file);
        }

        $this->research($business);
        $this->refresh($business);

        return $business->refresh();
    }

    public function addNotes(Business $business, string $notes): Source
    {
        $content = Text::paragraph($notes);
        $source = Source::create([
            'business_id' => $business->id,
            'kind' => 'notes',
            'label' => 'Notes you typed',
            'status' => $content === '' ? 'failed' : 'ok',
            'content' => $content,
            'error' => $content === '' ? 'Those notes were empty.' : null,
            'injection_flags' => $this->scanner->scan($content),
            'fetched_at' => now(),
        ]);

        if ($source->isUsable()) {
            $this->extract($source);
        }

        return $source;
    }

    public function addUrl(Business $business, string $url, string $kind = 'website'): Source
    {
        $url = $this->fetcher->normalizeUrl($url);
        $host = $this->fetcher->host($url);

        $source = Source::create([
            'business_id' => $business->id,
            'kind' => $kind,
            'label' => $this->labelFor($kind, $host),
            'url' => $url,
            'status' => 'pending',
        ]);

        if ($kind !== 'social' && $this->fetcher->isGoogleBusinessUrl($url)) {
            $this->markGoogleNeedsInput($source);

            return $source;
        }

        try {
            $result = $this->fetcher->fetch($url);
        } catch (Throwable $e) {
            Log::warning('Fetch failed', ['url' => $url, 'error' => $e->getMessage()]);
            $source->update([
                'status' => 'failed',
                'error' => 'We could not open that link. Check the address, or paste the details instead.',
                'fetched_at' => now(),
            ]);

            return $source;
        }

        $flags = $this->scanner->scan($result['text']);

        $source->update([
            'status' => $result['ok'] ? 'ok' : ($result['blocked'] ? 'blocked' : 'failed'),
            'http_status' => $result['status'] ?: null,
            'content' => $result['text'],
            'meta' => $result['meta'],
            'error' => $result['reason'],
            'injection_flags' => $flags,
            'fetched_at' => now(),
        ]);

        if ($source->isUsable()) {
            $this->extract($source);
        }

        return $source->refresh();
    }

    private function addGoogle(Business $business, string $url): Source
    {
        $source = Source::create([
            'business_id' => $business->id,
            'kind' => 'google',
            'label' => 'Google Business listing',
            'url' => $url,
            'status' => 'needs_input',
            'error' => "Google does not let other sites read Business listings, so we won't guess. Paste your address, hours and phone, or upload a screenshot of the listing.",
            'fetched_at' => now(),
        ]);

        $this->markGoogleNeedsInput($source);

        return $source;
    }

    private function markGoogleNeedsInput(Source $source): void
    {
        $source->update([
            'status' => 'needs_input',
            'error' => $source->error ?: "Google does not let other sites read Business listings, so we won't guess. Paste your address, hours and phone, or upload a screenshot of the listing.",
            'fetched_at' => now(),
        ]);

        Question::firstOrCreate(
            ['business_id' => $source->business_id, 'field' => 'google_details', 'status' => 'open'],
            [
                'prompt' => 'Copy the key details from your Google Business listing (address, hours, phone) here.',
                'reason' => 'We cannot read Google listings automatically, and we will not invent what it says.',
            ]
        );
    }

    /**
     * @return array{source: Source, file: SourceFile}
     */
    public function addFile(Business $business, UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $storedName = Str::random(12).'.'.$extension;
        $path = $file->storeAs('uploads/'.$business->id, $storedName, 'public');
        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');

        $source = Source::create([
            'business_id' => $business->id,
            'kind' => 'upload',
            'label' => $file->getClientOriginalName(),
            'status' => 'pending',
        ]);

        $record = SourceFile::create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'original_name' => $file->getClientOriginalName(),
            'mime' => (string) $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
            'path' => $path,
            'is_image' => $isImage,
        ]);

        if ($isImage) {
            $source->update([
                'status' => 'ok',
                'meta' => ['image' => true, 'url' => '/storage/'.$path],
                'fetched_at' => now(),
            ]);

            return ['source' => $source->refresh(), 'file' => $record];
        }

        if ($extension === 'pdf' || $file->getMimeType() === 'application/pdf') {
            $absolute = Storage::disk('public')->path($path);
            $read = $this->pdf->read($absolute);

            if ($read['error']) {
                $source->update(['status' => 'failed', 'error' => $read['error'], 'fetched_at' => now()]);

                return ['source' => $source->refresh(), 'file' => $record];
            }

            $source->update([
                'status' => 'ok',
                'content' => $read['text'],
                'meta' => ['pages' => $read['pages'], 'url' => '/storage/'.$path],
                'injection_flags' => $this->scanner->scan($read['text']),
                'fetched_at' => now(),
            ]);

            $this->extract($source);

            return ['source' => $source->refresh(), 'file' => $record];
        }

        if (in_array($extension, ['txt', 'csv', 'md'], true)) {
            $content = Text::limit((string) Storage::disk('public')->get($path), 40000);
            $source->update([
                'status' => $content === '' ? 'failed' : 'ok',
                'content' => $content,
                'error' => $content === '' ? 'That file was empty.' : null,
                'injection_flags' => $this->scanner->scan($content),
                'fetched_at' => now(),
            ]);

            if ($source->isUsable()) {
                $this->extract($source);
            }

            return ['source' => $source->refresh(), 'file' => $record];
        }

        $source->update([
            'status' => 'failed',
            'error' => 'We can read PDFs, text files and photos. This file type is not supported yet.',
            'fetched_at' => now(),
        ]);

        return ['source' => $source->refresh(), 'file' => $record];
    }

    /**
     * Search the web for this business and only adopt pages that look like it.
     *
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    public function research(Business $business): array
    {
        $query = trim($business->name.' '.($business->city ?: ''));
        $results = [];

        try {
            $results = $this->search->search($query, 6);

            Source::create([
                'business_id' => $business->id,
                'kind' => 'search',
                'label' => 'Web search: '.$query,
                'status' => 'ok',
                'content' => collect($results)->map(fn ($r) => $r['title'].' — '.$r['url']."\n".$r['snippet'])->implode("\n\n"),
                'meta' => ['query' => $query, 'results' => $results],
                'fetched_at' => now(),
            ]);
        } catch (SearchUnavailable $e) {
            Source::create([
                'business_id' => $business->id,
                'kind' => 'search',
                'label' => 'Web search',
                'status' => 'failed',
                'error' => $e->getMessage().' You can paste a link to your website instead.',
                'fetched_at' => now(),
            ]);
        }

        $this->askAboutIdentity($business, $results);

        return $results;
    }

    /**
     * @param  array<int, array{title: string, url: string, snippet: string}>  $results
     */
    private function askAboutIdentity(Business $business, array $results): void
    {
        $options = [];
        $webCandidates = 0;
        $hostsSeen = [];

        $others = Business::query()
            ->where('id', '!=', $business->id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($business->name)])
            ->limit(3)
            ->get();

        foreach ($others as $other) {
            $options[] = $other->name.($other->city ? ' — '.$other->city : ' — no city given').' (already in your dashboard)';
        }

        foreach (array_slice($results, 0, 5) as $result) {
            if (! Text::contains($result['title'], $business->name)) {
                continue;
            }

            $host = strtolower((string) parse_url($result['url'], PHP_URL_HOST));
            if ($host !== '' && isset($hostsSeen[$host])) {
                continue;
            }
            $hostsSeen[$host] = true;
            $options[] = $result['title'].' — '.$result['url'];
            $webCandidates++;
        }

        $options = array_values(array_unique($options));

        // One record with the same name is already a real ambiguity; several
        // web listings with the name is too. Anything else is noise.
        if ($others->isEmpty() && $webCandidates < 2) {
            return;
        }

        Question::firstOrCreate(
            ['business_id' => $business->id, 'field' => 'identity', 'status' => 'open'],
            [
                'prompt' => 'More than one business called "'.$business->name.'" showed up. Which one is yours?',
                'reason' => 'Picking the wrong one would put another business\'s address and phone number on your site.',
                'options' => array_slice($options, 0, 5),
            ]
        );
    }

    public function extract(Source $source): int
    {
        if (! $source->isUsable()) {
            return 0;
        }

        $business = $source->business;
        $content = (string) $source->content;

        // Never mine facts out of sentences that tried to instruct the AI.
        if (! empty($source->injection_flags)) {
            $content = $this->scanner->stripFlagged($content, $source->injection_flags);
        }

        $facts = $this->heuristics->extract(
            $content,
            (array) ($source->meta ?? []),
            $business->city
        );

        $written = $this->store->record($business, $source, $facts);

        $aiFacts = $this->aiFacts->extract($business, $source);
        if ($aiFacts !== []) {
            $written += $this->store->record($business, $source, $aiFacts);
        }

        return $written;
    }

    public function refresh(Business $business): void
    {
        $this->questions->sync($business);
        $business->status = 'ready';
        $business->save();
    }

    /**
     * @param  array<int, string>  $socials
     * @return array<int, string>
     */
    private function cleanSocials(array $socials): array
    {
        return collect($socials)
            ->filter(fn ($url) => is_string($url) && trim($url) !== '')
            ->map(fn (string $url) => $this->fetcher->normalizeUrl($url))
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    private function labelFor(string $kind, string $host): string
    {
        return match (true) {
            str_contains($host, 'instagram') => 'Instagram',
            str_contains($host, 'facebook') => 'Facebook',
            str_contains($host, 'tiktok') => 'TikTok',
            str_contains($host, 'linkedin') => 'LinkedIn',
            $kind === 'social' => 'Social profile: '.$host,
            default => 'Website: '.$host,
        };
    }
}
