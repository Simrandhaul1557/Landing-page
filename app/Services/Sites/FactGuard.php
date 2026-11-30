<?php

namespace App\Services\Sites;

use App\Models\Business;
use App\Support\Text;

/**
 * Last line of defence against invented details: any phone number, email or
 * link in the generated copy must exist in the approved facts.
 */
class FactGuard
{
    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<string, array<int, array{type: string, value: string}>>
     */
    public function inspect(Business $business, array $sections): array
    {
        $facts = $business->approvedFacts();
        $allowedEmails = collect([$facts->get('email')])
            ->merge($business->valuesFor('email'))
            ->filter()
            ->map(fn (string $email) => mb_strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();

        $allowedPhoneDigits = collect([$facts->get('phone')])
            ->merge($business->valuesFor('phone'))
            ->filter()
            ->map(fn (string $phone) => Text::digits($phone))
            ->filter(fn (string $digits) => strlen($digits) >= 7)
            ->unique()
            ->values()
            ->all();

        $allowedHosts = collect([$facts->get('website'), $business->website])
            ->merge($business->valuesFor('instagram'))
            ->merge($business->valuesFor('facebook'))
            ->merge((array) $business->socials)
            ->filter()
            ->map(function (string $url) {
                $host = parse_url(str_starts_with($url, 'http') ? $url : 'https://'.$url, PHP_URL_HOST);

                return $host ? strtolower($host) : null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $violations = [];

        foreach ($sections as $section) {
            $key = (string) ($section['key'] ?? '');
            $text = $this->textOf($section);

            $found = [];

            if (preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches)) {
                foreach (array_unique($matches[0]) as $email) {
                    if (! in_array(mb_strtolower($email), $allowedEmails, true)) {
                        $found[] = ['type' => 'email', 'value' => $email];
                    }
                }
            }

            if (preg_match_all('/(?:\+?\d[\d\s().\-]{7,}\d)/', $text, $matches)) {
                foreach (array_unique($matches[0]) as $phone) {
                    if (preg_match('/\d{1,2}\s?(am|pm)/i', $phone)) {
                        continue;
                    }
                    $digits = Text::digits($phone);
                    if (strlen($digits) < 9 || strlen($digits) > 15) {
                        continue;
                    }
                    $known = collect($allowedPhoneDigits)->contains(
                        fn (string $allowed) => $allowed === $digits
                            || str_ends_with($digits, $allowed)
                            || str_ends_with($allowed, $digits)
                    );
                    if (! $known) {
                        $found[] = ['type' => 'phone', 'value' => trim($phone)];
                    }
                }
            }

            if (preg_match_all('#https?://[^\s\'"<>]+#i', $text, $matches)) {
                foreach (array_unique($matches[0]) as $url) {
                    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                    if ($host !== '' && ! in_array($host, $allowedHosts, true)) {
                        $found[] = ['type' => 'link', 'value' => $url];
                    }
                }
            }

            if ($found !== []) {
                $violations[$key] = array_slice($found, 0, 6);
            }
        }

        return $violations;
    }

    /** @param array<string, mixed> $section */
    private function textOf(array $section): string
    {
        $parts = [
            (string) ($section['heading'] ?? ''),
            (string) ($section['subheading'] ?? ''),
            (string) ($section['body'] ?? ''),
        ];

        foreach ((array) ($section['items'] ?? []) as $item) {
            if (is_array($item)) {
                foreach ($item as $value) {
                    if (is_scalar($value)) {
                        $parts[] = (string) $value;
                    }
                }
            }
        }

        return implode("\n", $parts);
    }
}
