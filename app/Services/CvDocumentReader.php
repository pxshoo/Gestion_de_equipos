<?php

namespace App\Services;

use App\Exceptions\CvProcessingException;
use Spatie\PdfToText\Pdf;

class CvDocumentReader
{
    /** @return array{text: string, ocr: bool} */
    public function read(string $path, GeminiCvService $gemini, callable $onOcr): array
    {
        $image = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
        $text = $image ? '' : app(Pdf::class)->setPdf($path)
            ->setOptions(['layout', 'enc UTF-8'])->setTimeout(10)->text();

        if (mb_strlen($text) > 100000) {
            throw new CvProcessingException('El CV supera el límite de texto permitido.', 'pdf_text', 'Reduce la extensión del documento y vuelve a enviarlo.', false, 422);
        }

        $pages = explode("\f", $text);
        if (count($pages) > 1 && trim(end($pages)) === '') {
            array_pop($pages);
        }
        // Poppler conserva saltos de página: detecta también PDF mixtos con una
        // página escaneada o solo un encabezado, aunque otras páginas tengan texto.
        $sparsePage = str_contains($text, "\f") && collect($pages)->contains(
            fn ($page) => preg_match_all('/[\p{L}\p{N}]/u', $page) < 40,
        );
        if ($image || trim($text) === '' || $sparsePage) {
            $onOcr();
            $expectedPages = $image ? 1 : (str_contains($text, "\f") ? count($pages) : null);

            return ['text' => $gemini->transcribirCv($path, $expectedPages), 'ocr' => true];
        }

        return ['text' => $text, 'ocr' => false];
    }
}
