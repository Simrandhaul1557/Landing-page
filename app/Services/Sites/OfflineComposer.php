<?php

namespace App\Services\Sites;

use App\Models\Business;
use App\Support\Text;

/**
 * The no-AI path. It assembles sections out of approved facts only, so the
 * result is always publishable and never contains invented details.
 */
class OfflineComposer
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function compose(Business $business): array
    {
        $facts = $business->approvedFacts();
        $name = $facts->get('name') ?: $business->name;
        $city = $facts->get('city') ?: $business->city;
        $about = $facts->get('about');
        $phone = $facts->get('phone');
        $email = $facts->get('email');
        $address = $facts->get('address');
        $website = $facts->get('website') ?: $business->website;
        $year = $facts->get('year');

        $services = $business->valuesFor('service');
        $prices = $business->valuesFor('price')->map(fn (string $price) => $this->parsePrice($price))->values();
        $hours = $business->valuesFor('hours');
        $socials = $this->socials($business);
        $photos = $business->photoUrls();

        $sections = [];

        $pills = collect([$city, $services->first()])->filter()->unique()->values()->all();

        // A one-sentence description becomes the hero's subheading; repeating it
        // as body copy reads like a mistake, so only longer copy gets a body.
        $sentences = $about ? (preg_split('/(?<=[.!?])\s+/u', $about, -1, PREG_SPLIT_NO_EMPTY) ?: []) : [];

        $sections[] = [
            'key' => 'hero',
            'type' => 'hero',
            'heading' => $name,
            'subheading' => $this->heroSubheading($about, $city, $services->first()),
            'body' => count($sentences) > 1 ? Text::limit($about, 300) : null,
            'items' => array_map(fn ($label) => ['label' => $label], $pills),
            'status' => 'ready',
        ];

        $sections[] = $about
            ? [
                'key' => 'about',
                'type' => 'about',
                'heading' => 'About '.$name,
                'subheading' => $year ? 'Serving '.($city ?: 'the local area').' since '.$year : null,
                'body' => $about,
                'items' => [],
                'status' => 'ready',
            ]
            : [
                'key' => 'about',
                'type' => 'about',
                'heading' => 'About '.$name,
                'subheading' => null,
                'body' => null,
                'items' => [],
                'status' => 'needs_input',
                'flags' => ['missing' => ['about']],
            ];

        if ($services->isNotEmpty() || $prices->isNotEmpty()) {
            $priceByName = $prices->keyBy(fn (array $item) => Text::normalizeValue($item['name']));
            $items = $services->map(function (string $service) use ($priceByName) {
                $price = $priceByName->get(Text::normalizeValue($service));

                return array_filter([
                    'name' => $service,
                    'detail' => $price['price'] ?? null,
                ]);
            })->values()->all();

            if ($items === []) {
                $items = $prices->map(fn (array $item) => array_filter([
                    'name' => $item['name'],
                    'detail' => $item['price'],
                ]))->values()->all();
            }

            $sections[] = [
                'key' => 'services',
                'type' => 'services',
                'heading' => 'What we offer',
                'subheading' => $city ? 'Available in '.$city : null,
                'body' => null,
                'items' => $items,
                'status' => 'ready',
            ];
        } else {
            $sections[] = [
                'key' => 'services',
                'type' => 'services',
                'heading' => 'What we offer',
                'subheading' => null,
                'body' => null,
                'items' => [],
                'status' => 'needs_input',
                'flags' => ['missing' => ['service']],
            ];
        }

        if ($prices->isNotEmpty()) {
            $sections[] = [
                'key' => 'pricing',
                'type' => 'pricing',
                'heading' => 'Prices',
                'subheading' => 'Taken from the price list you shared.',
                'body' => null,
                'items' => $prices->filter(fn (array $item) => filled($item['price']))->values()->all(),
                'status' => 'ready',
            ];
        }

        if ($photos !== []) {
            $sections[] = [
                'key' => 'gallery',
                'type' => 'gallery',
                'heading' => 'A look inside',
                'subheading' => null,
                'body' => null,
                'items' => array_map(fn (string $url) => [
                    'url' => $url,
                    'alt' => $name.' — photo supplied by the owner',
                ], array_slice($photos, 0, 9)),
                'status' => 'ready',
            ];
        }

        if ($hours->isNotEmpty()) {
            $sections[] = [
                'key' => 'hours',
                'type' => 'hours',
                'heading' => 'Opening hours',
                'subheading' => null,
                'body' => null,
                'items' => $hours->map(fn (string $line) => ['text' => $line])->values()->all(),
                'status' => 'ready',
            ];
        }

        $contactItems = collect([
            $phone ? ['label' => 'Phone', 'value' => $phone, 'href' => 'tel:'.preg_replace('/[^\d+]/', '', $phone)] : null,
            $email ? ['label' => 'Email', 'value' => $email, 'href' => 'mailto:'.$email] : null,
            $address ? ['label' => 'Address', 'value' => $address] : null,
            $website ? ['label' => 'Website', 'value' => $website, 'href' => $website] : null,
        ])->filter()->values();

        foreach ($socials as $label => $url) {
            $contactItems->push(['label' => $label, 'value' => $url, 'href' => $url]);
        }

        $missingContact = collect([
            $phone ? null : 'phone',
            $email ? null : 'email',
            $address ? null : 'address',
        ])->filter()->values()->all();

        $sections[] = [
            'key' => 'contact',
            'type' => 'contact',
            'heading' => $phone || $email ? 'Get in touch' : 'Find us',
            'subheading' => $city,
            'body' => null,
            'items' => $contactItems->all(),
            // Any real contact route is enough to show the section; what is
            // missing is listed for the editor rather than hiding everything.
            'status' => $contactItems->isNotEmpty() ? 'ready' : 'needs_input',
            'flags' => $missingContact === [] ? null : ['missing' => $missingContact],
        ];

        $sections[] = [
            'key' => 'footer',
            'type' => 'footer',
            'heading' => $name,
            'subheading' => null,
            'body' => $city,
            'items' => $socials === [] ? [] : collect($socials)->map(fn ($url, $label) => [
                'label' => $label,
                'href' => $url,
            ])->values()->all(),
            'status' => 'ready',
        ];

        return $sections;
    }

    private function heroSubheading(?string $about, ?string $city, ?string $service): ?string
    {
        $sentence = Text::firstSentence($about, 120);
        if ($sentence) {
            return $sentence;
        }

        $bits = array_values(array_filter([$city, $service]));

        return $bits === [] ? null : implode(' · ', array_unique($bits));
    }

    /** @return array<string, string> */
    public function socials(Business $business): array
    {
        $socials = [];

        foreach ($business->valuesFor('instagram') as $url) {
            $socials['Instagram'] ??= $url;
        }
        foreach ($business->valuesFor('facebook') as $url) {
            $socials['Facebook'] ??= $url;
        }
        foreach ((array) $business->socials as $url) {
            if (! is_string($url) || trim($url) === '') {
                continue;
            }
            $label = match (true) {
                str_contains($url, 'instagram') => 'Instagram',
                str_contains($url, 'facebook') => 'Facebook',
                str_contains($url, 'tiktok') => 'TikTok',
                str_contains($url, 'linkedin') => 'LinkedIn',
                str_contains($url, 'x.com'), str_contains($url, 'twitter') => 'X',
                default => 'Social',
            };
            $socials[$label] ??= trim($url);
        }

        return $socials;
    }

    /** @return array{name: string, price: ?string} */
    private function parsePrice(string $value): array
    {
        if (preg_match('/^(.*?)\s*[—–-]\s*([£$€]\s?[\d.,]+)\s*$/u', $value, $m)) {
            return ['name' => trim($m[1]), 'price' => trim($m[2])];
        }

        if (preg_match('/^([£$€]\s?[\d.,]+)\s+(.*)$/u', $value, $m)) {
            return ['name' => trim($m[2]), 'price' => trim($m[1])];
        }

        return ['name' => trim($value), 'price' => null];
    }
}
