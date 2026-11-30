<?php

namespace App\Services\Facts;

use App\Support\Text;

/**
 * Pulls facts straight out of the evidence with patterns. Everything it finds
 * is traceable to a quote, and nothing is inferred.
 */
class HeuristicExtractor
{
    private const BUSINESS_TYPES = '/Business|Store|Restaurant|Cafe|Bakery|Salon|Clinic|Hotel|Bar|Shop|Organization|ProfessionalService|LocalBusiness/i';

    /**
     * @return array<int, array{field: string, value: string, quote: ?string, confidence: float}>
     */
    public function extract(string $text, array $meta = [], ?string $city = null): array
    {
        $facts = [];

        foreach ($this->fromJsonLd($meta['jsonld'] ?? []) as $fact) {
            $facts[] = $fact;
        }

        foreach ($this->fromText($text, $meta, $city) as $fact) {
            $facts[] = $fact;
        }

        return $this->dedupe($facts);
    }

    private function fromJsonLd(array $blocks): array
    {
        $facts = [];
        $nodes = [];

        foreach ($blocks as $block) {
            foreach (Text::jsonLdNodes($block) as $node) {
                $nodes[] = $node;
            }
        }

        $add = function (string $field, ?string $value, float $confidence = 0.9) use (&$facts) {
            $value = Text::clean($value);
            if ($value !== '') {
                $facts[] = ['field' => $field, 'value' => $value, 'quote' => null, 'confidence' => $confidence];
            }
        };

        foreach ($nodes as $node) {
            $types = $node['@type'] ?? '';
            $types = is_array($types) ? implode(' ', $types) : (string) $types;
            if (! preg_match(self::BUSINESS_TYPES, $types)) {
                continue;
            }

            $add('name', $this->stringValue($node['name'] ?? null));
            $add('about', $this->stringValue($node['description'] ?? null), 0.85);

            $phone = $node['telephone'] ?? null;
            foreach ((array) $phone as $number) {
                $add('phone', $this->stringValue($number));
            }

            $add('email', $this->stringValue($node['email'] ?? null));

            if (isset($node['url'])) {
                $add('website', $this->stringValue($node['url']), 0.8);
            }

            if (isset($node['address'])) {
                $address = $node['address'];
                if (is_string($address)) {
                    $add('address', $address);
                } elseif (is_array($address)) {
                    $parts = array_filter([
                        $this->stringValue($address['streetAddress'] ?? null),
                        $this->stringValue($address['addressLocality'] ?? null),
                        $this->stringValue($address['addressRegion'] ?? null),
                        $this->stringValue($address['postalCode'] ?? null),
                    ]);
                    $add('address', implode(', ', $parts));
                    $add('city', $this->stringValue($address['addressLocality'] ?? null));
                }
            }

            foreach ((array) ($node['sameAs'] ?? []) as $link) {
                $this->addSocial($facts, $this->stringValue($link));
            }

            foreach ((array) ($node['openingHoursSpecification'] ?? []) as $spec) {
                if (! is_array($spec)) {
                    continue;
                }
                $days = array_filter((array) ($spec['dayOfWeek'] ?? []));
                $days = array_map(fn ($day) => ucfirst(strtolower(str_replace('https://schema.org/', '', (string) $day))), $days);
                $opens = $this->stringValue($spec['opens'] ?? null);
                $closes = $this->stringValue($spec['closes'] ?? null);
                $line = trim(implode(', ', $days));
                if ($line !== '' && $opens !== '') {
                    $line .= ': '.$opens.($closes !== '' ? '–'.$closes : '');
                    $add('hours', $line, 0.85);
                }
            }

            foreach ((array) ($node['openingHours'] ?? []) as $line) {
                $add('hours', $this->stringValue($line), 0.8);
            }

            if (isset($node['foundingDate'])) {
                if (preg_match('/((?:19|20)\d{2})/', (string) $node['foundingDate'], $m)) {
                    $add('year', $m[1], 0.8);
                }
            }

            $offers = $node['hasOfferCatalog']['itemListElement'] ?? $node['makesOffer'] ?? [];
            foreach ((array) $offers as $offer) {
                if (! is_array($offer)) {
                    continue;
                }
                $item = $offer['itemOffered']['name'] ?? $offer['name'] ?? null;
                $name = $this->stringValue($item);
                $add('service', $name, 0.75);

                $price = $offer['price'] ?? $offer['offers']['price'] ?? null;
                if ($name !== '' && is_scalar($price)) {
                    $currency = $offer['priceCurrency'] ?? '£';
                    $add('price', $name.' — '.$this->symbolFor((string) $currency).$price, 0.75);
                }
            }
        }

        return $facts;
    }

    private function fromText(string $text, array $meta, ?string $city): array
    {
        $facts = [];
        $text = Text::clean($text);

        $add = function (string $field, ?string $value, ?string $quote, float $confidence = 0.7) use (&$facts) {
            $value = Text::clean($value);
            if ($value !== '') {
                $facts[] = [
                    'field' => $field,
                    'value' => Text::limit($value, 300),
                    'quote' => $quote ? Text::limit(Text::collapse($quote), 240) : null,
                    'confidence' => $confidence,
                ];
            }
        };

        if (! empty($meta['description'])) {
            $add('about', (string) $meta['description'], (string) $meta['description'], 0.75);
        }

        // Emails
        if (preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches)) {
            foreach (array_slice(array_unique($matches[0]), 0, 3) as $email) {
                if (preg_match('/\.(png|jpg|jpeg|gif|webp|svg|css|js)$/i', $email)) {
                    continue;
                }
                $add('email', $email, $this->lineContaining($text, $email), 0.85);
            }
        }

        // Phone numbers
        if (preg_match_all('/(?:\+?\d{1,3}[\s.\-]?)?(?:\(?\d{2,5}\)?[\s.\-]?){2,4}\d{3,4}/', $text, $matches)) {
            $seen = [];
            foreach ($matches[0] as $candidate) {
                $digits = Text::digits($candidate);
                $length = strlen($digits);
                if ($length < 9 || $length > 15 || isset($seen[$digits])) {
                    continue;
                }
                // Skip prices, years and long reference numbers.
                if (preg_match('/[£$€]/', $candidate) || preg_match('/^(19|20)\d{2}$/', $digits)) {
                    continue;
                }
                $quote = $this->lineContaining($text, $candidate);
                if (preg_match('/\b(price|total|vat|order|invoice|ref)\b/i', (string) $quote)) {
                    continue;
                }
                $seen[$digits] = true;
                $add('phone', trim($candidate), $quote, 0.8);
                if (count($seen) >= 3) {
                    break;
                }
            }
        }

        // Opening hours
        if (preg_match_all('/^((?:mon|tue|wed|thu|fri|sat|sun)[a-z]*\.?(?:\s*(?:-|–|to|&)\s*(?:mon|tue|wed|thu|fri|sat|sun)[a-z]*\.?)?\s*[:\-–—]\s*[^\n]{3,70})$/mi', $text, $matches)) {
            foreach (array_slice(array_unique(array_map('trim', $matches[1])), 0, 10) as $line) {
                $add('hours', $line, $line, 0.75);
            }
        }

        // Price list lines, both "Item — £4.50" and "£4.50 Item"
        $this->priceLines($text, $add);

        // The same details written as sentences, which is what the prompt box produces.
        $this->proseFacts($text, $add);

        // Established year
        if (preg_match('/(?:established|since|est\.?)\s*(?:in\s*)?((?:19|20)\d{2})/i', $text, $m)) {
            $add('year', $m[1], $this->lineContaining($text, $m[0]), 0.7);
        }

        // City mentioned in the evidence
        if ($city && $city !== '' && Text::contains($text, $city)) {
            $add('city', $city, $this->lineContaining($text, $city), 0.6);
        }

        return $facts;
    }

    private function priceLines(string $text, callable $add): void
    {
        $cash = '(?:[£$€]|GBP|USD|EUR)'; // PDFs often spell the currency out
        $patterns = [
            '/^([\p{L}0-9\'&()\/ .+\-]{2,46}?)\s*[–—\-:]{1,2}\s*('.$cash.'\s?\d{1,4}(?:[.,]\d{2})?)\s*$/mu',
            '/^('.$cash.'\s?\d{1,4}(?:[.,]\d{2})?)\s*(?:[–—\-:]|\s)\s*([\p{L}][\p{L}0-9\'&()\/ .+\-]{2,46})\s*$/mu',
        ];

        $items = [];
        foreach ($patterns as $pattern) {
            if (! preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach (array_slice($matches, 0, 30) as $match) {
                $name = trim($match[1]);
                $price = trim($match[2]);
                if (! preg_match('/^(?:[£$€]|GBP|USD|EUR)/i', $price)) {
                    [$name, $price] = [$price, $name];
                }
                $price = str_ireplace(['GBP', 'USD', 'EUR'], ['£', '$', '€'], $price);
                if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
                    continue;
                }
                $key = Text::normalizeValue($name);
                if (isset($items[$key])) {
                    continue;
                }
                $items[$key] = true;
                $add('service', $name, $name.' '.$price, 0.7);
                $add('price', $name.' — '.$price, $name.' '.$price, 0.7);
            }
        }
    }

    /**
     * Owners type a paragraph, not a tidy list. These patterns read sentences the
     * owner wrote and keep the sentence as the quote, so nothing is inferred.
     */
    private function proseFacts(string $text, callable $add): void
    {
        $sentences = preg_split('/(?<=[.!?])\s+|\R+/u', $text) ?: [];
        $cash = '(?:£|\$|€|GBP|USD|EUR)';

        foreach (array_slice($sentences, 0, 80) as $sentence) {
            $sentence = trim($sentence);
            if (mb_strlen($sentence) < 8) {
                continue;
            }

            // "Open Tuesday to Saturday, 9am to 5pm."
            if (preg_match('/\bopen(?:ing)?\s+(?:on\s+)?((?:mon|tue|wed|thu|fri|sat|sun)[a-z]*\.?(?:\s*(?:-|–|to|through|until|&)\s*(?:mon|tue|wed|thu|fri|sat|sun)[a-z]*\.?)?)\s*,?\s*(?:from\s+)?(\d{1,2}(?::\d{2})?\s*(?:am|pm)?)\s*(?:-|–|to|until|till)\s*(\d{1,2}(?::\d{2})?\s*(?:am|pm)?)/i', $sentence, $m)) {
                $add('hours', ucfirst($m[1]).': '.$m[2].'–'.$m[3], $sentence, 0.7);
            }

            // "A hand-tied bouquet is £35." / "Bouquets cost £35." / "Classes start at £12."
            if (preg_match_all('/([\p{L}][\p{L}0-9\'&()\/ .+\-]{2,50}?)\s+(?:is|are|costs?|cost|start(?:s)?\s+(?:at|from)|from)\s+(?:just\s+|only\s+)?('.$cash.')\s?(\d{1,4}(?:[.,]\d{2})?)/u', $sentence, $matches, PREG_SET_ORDER)) {
                foreach (array_slice($matches, 0, 6) as $match) {
                    $name = $this->itemName($match[1]);
                    $price = $this->money($match[2], $match[3]);
                    if ($name === '' || $price === '') {
                        continue;
                    }
                    $add('service', $name, $sentence, 0.65);
                    $add('price', $name.' — '.$price, $sentence, 0.65);
                }
            }

            // "£35 for a hand-tied bouquet."
            if (preg_match_all('/('.$cash.')\s?(\d{1,4}(?:[.,]\d{2})?)\s+(?:for|per)\s+([^.,;\n]{2,50})/u', $sentence, $matches, PREG_SET_ORDER)) {
                foreach (array_slice($matches, 0, 6) as $match) {
                    $name = $this->itemName($match[3]);
                    $price = $this->money($match[1], $match[2]);
                    if ($name === '' || $price === '') {
                        continue;
                    }
                    $add('service', $name, $sentence, 0.65);
                    $add('price', $name.' — '.$price, $sentence, 0.65);
                }
            }

            // "We sell seasonal bouquets, wedding flowers and weekly subscriptions."
            if (preg_match('/\b(?:we|i)\s+(?:sell|offer|make|bake|provide|stock|teach|hire|serve)\s+([^.;\n]{3,160})/iu', $sentence, $m)) {
                $items = preg_split('/\s*(?:,|;|\band\b|&|\+)\s*/iu', $m[1]) ?: [];
                foreach (array_slice($items, 0, 8) as $item) {
                    $item = preg_replace('/\s+(?:too|as well|and more|etc)\.?$/iu', '', trim($item)) ?? $item;
                    $item = $this->itemName($item);
                    if ($item === '' || preg_match('/^(?:at|in|on|for|from|to|with|by|about)\b/i', $item)) {
                        continue;
                    }
                    $add('service', $item, $sentence, 0.6);
                }
            }
        }
    }

    private function itemName(string $value): string
    {
        $value = trim($value, " \t\n\r\0\x0B,.;:-–—");
        $value = preg_replace('/^(?:and|or|our|the|a|an|my|we|i)\s+/i', '', $value) ?? $value;
        $value = Text::clean($value);

        return mb_strlen($value) >= 3 && mb_strlen($value) <= 60 ? $value : '';
    }

    private function money(string $currency, string $amount): string
    {
        $symbol = match (strtoupper($currency)) {
            'GBP' => '£',
            'USD' => '$',
            'EUR' => '€',
            default => $currency,
        };

        $amount = str_replace(',', '.', trim($amount));

        return $amount === '' ? '' : $symbol.$amount;
    }

    private function addSocial(array &$facts, string $link): void
    {
        $link = trim($link);
        if ($link === '') {
            return;
        }

        $field = match (true) {
            str_contains($link, 'instagram.com') => 'instagram',
            str_contains($link, 'facebook.com') => 'facebook',
            default => null,
        };

        if ($field) {
            $facts[] = ['field' => $field, 'value' => $link, 'quote' => null, 'confidence' => 0.85];
        }
    }

    private function dedupe(array $facts): array
    {
        $unique = [];

        foreach ($facts as $fact) {
            if (! in_array($fact['field'], \App\Models\Business::factFields(), true)) {
                continue;
            }
            $normalized = Text::normalizeValue($fact['value']);
            if ($normalized === '') {
                continue;
            }
            $key = $fact['field'].'|'.$normalized;
            if (! isset($unique[$key]) || $unique[$key]['confidence'] < $fact['confidence']) {
                $unique[$key] = $fact;
            }
        }

        return array_values($unique);
    }

    private function lineContaining(string $text, string $needle): ?string
    {
        foreach (explode("\n", $text) as $line) {
            if (Text::contains($line, $needle)) {
                $line = trim($line);
                // A typed paragraph is one long line: quote the sentence instead.
                if (mb_strlen($line) <= 240) {
                    return $line;
                }
                break;
            }
        }

        foreach (preg_split('/(?<=[.!?])\s+/u', $text) ?: [] as $sentence) {
            if (Text::contains($sentence, $needle)) {
                return trim($sentence);
            }
        }

        return null;
    }

    private function stringValue(mixed $value): string
    {
        if (is_scalar($value)) {
            return Text::collapse((string) $value);
        }

        return '';
    }

    private function symbolFor(string $currency): string
    {
        return match (strtoupper($currency)) {
            'USD' => '$',
            'EUR' => '€',
            default => '£',
        };
    }
}
