<?php

namespace App\Services;

abstract class BaseReportPdfGenerator
{
    protected const PAGE_WIDTH = 595.28;  // A4 pt
    protected const PAGE_HEIGHT = 841.89; // A4 pt
    protected const MARGIN_X = 36.0;
    protected const CONTENT_WIDTH = 523.28;

    /** @var array<int, string> */
    protected array $pages = [];
    protected string $currentStream = '';
    protected float $cursorY = 805.0;

    protected function startNewPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = 805.0;
    }

    protected function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < 40.0) {
            $this->startNewPage();
        }
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    protected function drawFilledRect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q\n",
            $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h
        );
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $fillRgb
     * @param  array{0: float, 1: float, 2: float}  $strokeRgb
     */
    protected function drawStrokedFilledRect(float $x, float $y, float $w, float $h, array $fillRgb, array $strokeRgb): void
    {
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F rg %.3F %.3F %.3F RG 0.6 w %.2F %.2F %.2F %.2F re B Q\n",
            $fillRgb[0], $fillRgb[1], $fillRgb[2],
            $strokeRgb[0], $strokeRgb[1], $strokeRgb[2],
            $x, $y, $w, $h
        );
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    protected function drawText(float $x, float $y, string $text, string $font, float $size, array $rgb): void
    {
        $encoded = $this->encodePdfText($text);
        $this->currentStream .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $encoded
        );
    }

    protected function encodePdfText(string $text): string
    {
        $clean = str_replace(['•', '➔', '→', '—', '–'], ['-', '->', '->', '-', '-'], $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
        if (! is_string($converted)) {
            $converted = preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? '';
        }

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $converted);
    }

    protected function truncate(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($text, 'UTF-8') <= $max) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $max - 3), 'UTF-8') . '...';
    }

    protected function output(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageObjIds = [];
        $nextId = 5;
        foreach ($this->pages as $streamContent) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($streamContent) . " >>\nstream\n{$streamContent}endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageObjIds[] = $pageId;
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kidsStr}] /Count " . count($pageObjIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
