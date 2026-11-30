<?php

namespace App\Services\Ingest;

use App\Support\Text;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfText
{
    /**
     * @return array{text: string, pages: int, error: ?string}
     */
    public function read(string $absolutePath): array
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $pages = $pdf->getPages();
            $text = Text::clean($pdf->getText());

            $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
            $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

            if (mb_strlen($text) < 20) {
                return [
                    'text' => '',
                    'pages' => count($pages),
                    'error' => 'This PDF looks scanned or image-only, so there is no text to read. Upload a text PDF, or type the details you want us to use.',
                ];
            }

            return ['text' => Text::limit($text, 40000), 'pages' => count($pages), 'error' => null];
        } catch (Throwable $e) {
            return [
                'text' => '',
                'pages' => 0,
                'error' => 'We could not read that PDF ('.$e->getMessage().'). Try another copy or paste the text.',
            ];
        }
    }
}
