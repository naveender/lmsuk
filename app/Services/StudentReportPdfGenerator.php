<?php

namespace App\Services;

class StudentReportPdfGenerator
{
    private const PAGE_WIDTH = 595.28;  // A4 pt
    private const PAGE_HEIGHT = 841.89; // A4 pt
    private const MARGIN_X = 36.0;
    private const CONTENT_WIDTH = 523.28;

    /** @var array<int, string> */
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = 805.0;

    /**
     * Render a full Individual Student Report payload into valid PDF 1.4 bytes.
     *
     * @param  array<string, mixed>  $report
     */
    public static function generate(array $report): string
    {
        $gen = new self();
        $gen->build($report);
        return $gen->output();
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function build(array $report): void
    {
        $this->startNewPage();

        $student = $report['student'];
        $paper = $report['paper'];
        $attempt = $report['attempt'];
        $kpis = $report['kpis'];

        // Header Banner
        $this->drawFilledRect(self::MARGIN_X, $this->cursorY - 58, self::CONTENT_WIDTH, 58, [0.024, 0.188, 0.502]);
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 22, 'Individual Student Report', 'F2', 16, [1, 1, 1]);
        $subLine = sprintf(
            '%s (%s • %s)   |   Test: %s (%d Questions)',
            $student['name'],
            $student['class_label'],
            $student['code'],
            $paper['title'],
            $paper['total_questions']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 39, $this->truncate($subLine, 92), 'F1', 9.5, [0.88, 0.93, 1.0]);
        $metaLine = sprintf(
            '%s: %s   |   Time Taken: %s   |   %s',
            $attempt['completed_label'],
            $attempt['completed_at_fmt'],
            $attempt['time_long'],
            $paper['allocated_label']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 51, $this->truncate($metaLine, 100), 'F1', 8.5, [0.78, 0.86, 0.98]);

        $this->cursorY -= 72;

        // 4 KPI Cards
        $cardGap = 8.0;
        $cardW = (self::CONTENT_WIDTH - ($cardGap * 3)) / 4.0;
        $cardH = 56.0;
        $kpiCards = [
            [
                'title' => 'Total Score',
                'value' => "{$kpis['score_earned']} / {$kpis['score_max']} Marks",
                'sub'   => "{$kpis['score_percentage']}% ({$kpis['status_badge']})",
                'accent' => $kpis['passed'] === false ? [0.91, 0.25, 0.28] : [0.06, 0.65, 0.45],
            ],
            [
                'title' => 'Accuracy',
                'value' => "{$kpis['accuracy_percentage']}%",
                'sub'   => $this->truncate($kpis['accuracy_summary'], 34),
                'accent' => [0.08, 0.56, 0.72],
            ],
            [
                'title' => 'Percentile Rank',
                'value' => "{$kpis['percentile_ordinal']} Percentile",
                'sub'   => $this->truncate($kpis['rank_subtext'], 34),
                'accent' => [0.85, 0.55, 0.08],
            ],
            [
                'title' => 'Time Taken',
                'value' => $attempt['time_short'],
                'sub'   => $paper['allocated_label'],
                'accent' => [0.10, 0.64, 0.36],
            ],
        ];

        foreach ($kpiCards as $i => $kc) {
            $cx = self::MARGIN_X + $i * ($cardW + $cardGap);
            $cy = $this->cursorY - $cardH;
            $this->drawStrokedFilledRect($cx, $cy, $cardW, $cardH, [0.98, 0.99, 1.0], [0.87, 0.90, 0.94]);
            $this->drawFilledRect($cx, $cy + $cardH - 3, $cardW, 3, $kc['accent']);
            $this->drawText($cx + 8, $cy + 40, $kc['title'], 'F1', 8, [0.42, 0.48, 0.57]);
            $this->drawText($cx + 8, $cy + 24, $this->truncate($kc['value'], 22), 'F2', 11.5, [0.06, 0.11, 0.25]);
            $this->drawText($cx + 8, $cy + 10, $kc['sub'], 'F1', 7.5, [0.38, 0.45, 0.54]);
        }

        $this->cursorY -= ($cardH + 14);

        // Two-Column Breakdown: Subject & Topic + Question Type
        $subTopics = $report['subject_topic_breakdown'] ?? [];
        $qTypes = $report['question_type_breakdown'] ?? [];
        $midRows = max(1, count($subTopics), count($qTypes));
        $midHeight = 28 + ($midRows * 19) + 8;
        $this->ensureSpace($midHeight + 10);

        $colW = (self::CONTENT_WIDTH - 10) / 2.0;
        $leftX = self::MARGIN_X;
        $rightX = self::MARGIN_X + $colW + 10;
        $boxBottomY = $this->cursorY - $midHeight;

        $this->drawStrokedFilledRect($leftX, $boxBottomY, $colW, $midHeight, [1, 1, 1], [0.87, 0.90, 0.94]);
        $this->drawStrokedFilledRect($rightX, $boxBottomY, $colW, $midHeight, [1, 1, 1], [0.87, 0.90, 0.94]);

        $this->drawText($leftX + 10, $this->cursorY - 16, 'Performance by Subject & Topic', 'F2', 10, [0.06, 0.11, 0.25]);
        $this->drawText($rightX + 10, $this->cursorY - 16, 'Question Type Breakdown', 'F2', 10, [0.06, 0.11, 0.25]);

        $rowY = $this->cursorY - 34;
        if (empty($subTopics)) {
            $this->drawText($leftX + 10, $rowY, 'No topic data recorded.', 'F1', 8.5, [0.45, 0.52, 0.60]);
        } else {
            foreach ($subTopics as $idx => $st) {
                $ry = $rowY - ($idx * 19);
                $this->drawText($leftX + 10, $ry, $this->truncate($st['label'], 28), 'F1', 8.5, [0.18, 0.24, 0.34]);
                // Progress track
                $barX = $leftX + 148;
                $barW = 72.0;
                $this->drawFilledRect($barX, $ry + 1, $barW, 5.5, [0.92, 0.94, 0.96]);
                $fillW = max(2.0, $barW * ($st['percentage'] / 100.0));
                $barColor = $st['percentage'] >= 80 ? [0.09, 0.64, 0.35] : ($st['percentage'] >= 60 ? [0.92, 0.55, 0.12] : [0.90, 0.24, 0.26]);
                $this->drawFilledRect($barX, $ry + 1, $fillW, 5.5, $barColor);
                $this->drawText($barX + $barW + 6, $ry, $st['percentage'] . '%', 'F2', 8.5, $barColor);
            }
        }

        if (empty($qTypes)) {
            $this->drawText($rightX + 10, $rowY, 'No question type data recorded.', 'F1', 8.5, [0.45, 0.52, 0.60]);
        } else {
            foreach ($qTypes as $idx => $qt) {
                $ry = $rowY - ($idx * 19);
                $this->drawText($rightX + 10, $ry, $this->truncate($qt['label'], 24), 'F1', 8.5, [0.18, 0.24, 0.34]);
                $this->drawText($rightX + 140, $ry, $this->truncate($qt['detail'], 18), 'F1', 8, [0.38, 0.45, 0.54]);
                $pctColor = $qt['percentage'] >= 80 ? [0.09, 0.64, 0.35] : ($qt['percentage'] >= 60 ? [0.85, 0.55, 0.10] : [0.90, 0.24, 0.26]);
                $this->drawText($rightX + $colW - 30, $ry, $qt['percentage'] . '%', 'F2', 8.5, $pctColor);
            }
        }

        $this->cursorY = $boxBottomY - 14;

        // Question-by-Question Table
        $this->ensureSpace(58);
        $this->drawText(self::MARGIN_X, $this->cursorY - 10, 'Question-by-Question Breakdown (' . count($report['questions']) . ' Questions)', 'F2', 11, [0.06, 0.11, 0.25]);
        $this->cursorY -= 20;

        $this->drawTableHeader();

        foreach ($report['questions'] as $q) {
            $rowH = 20.0;
            if ($this->cursorY - $rowH < 44) {
                $this->startNewPage();
                $this->drawText(self::MARGIN_X, $this->cursorY - 10, 'Question-by-Question Breakdown (Continued)', 'F2', 10.5, [0.06, 0.11, 0.25]);
                $this->cursorY -= 18;
                $this->drawTableHeader();
            }

            $ry = $this->cursorY - $rowH;
            $this->drawStrokedFilledRect(self::MARGIN_X, $ry, self::CONTENT_WIDTH, $rowH, [1, 1, 1], [0.91, 0.93, 0.96]);

            $x = self::MARGIN_X;
            $this->drawText($x + 5, $ry + 7, $q['q_label'], 'F2', 8, [0.06, 0.11, 0.25]);
            $this->drawText($x + 28, $ry + 7, $this->truncate($q['title'], 30), 'F1', 8, [0.15, 0.20, 0.28]);
            $this->drawText($x + 178, $ry + 7, $this->truncate($q['type_short'], 14), 'F1', 7.5, [0.35, 0.42, 0.50]);
            $this->drawText($x + 245, $ry + 7, $q['difficulty'], 'F1', 7.5, [0.35, 0.42, 0.50]);
            $this->drawText($x + 287, $ry + 7, $q['marks_display'], 'F2', 8, [0.10, 0.15, 0.25]);
            $this->drawText($x + 322, $ry + 7, $this->truncate($q['student_answer'], 17), 'F1', 7.5, [0.18, 0.24, 0.34]);
            $this->drawText($x + 402, $ry + 7, $this->truncate($q['correct_answer'], 15), 'F1', 7.5, [0.18, 0.24, 0.34]);

            [$bg, $fg] = match ($q['status_key']) {
                'correct', 'graded' => [[0.86, 0.99, 0.90], [0.08, 0.50, 0.24]],
                'partial', 'pending' => [[0.99, 0.95, 0.78], [0.68, 0.35, 0.04]],
                'incorrect' => [[0.99, 0.89, 0.89], [0.72, 0.11, 0.11]],
                default => [[0.94, 0.95, 0.97], [0.39, 0.45, 0.55]],
            };
            $this->drawFilledRect($x + 472, $ry + 4, 46, 12, $bg);
            $this->drawText($x + 477, $ry + 7.5, $q['status_label'], 'F2', 7.2, $fg);

            $this->cursorY = $ry;
        }

        // Footer timestamp
        if ($this->cursorY > 36) {
            $this->drawText(self::MARGIN_X, 24, 'Generated on ' . ($report['generated_at'] ?? now()->format('M d, Y')) . ' • Aspire Learners Admin Report', 'F1', 7.5, [0.55, 0.60, 0.68]);
        }

        $this->pages[] = $this->currentStream;
    }

    private function drawTableHeader(): void
    {
        $h = 20.0;
        $y = $this->cursorY - $h;
        $this->drawStrokedFilledRect(self::MARGIN_X, $y, self::CONTENT_WIDTH, $h, [0.95, 0.97, 0.99], [0.85, 0.88, 0.93]);
        $x = self::MARGIN_X;
        $this->drawText($x + 5, $y + 7, 'Q#', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 28, $y + 7, 'Question Title', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 178, $y + 7, 'Type', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 245, $y + 7, 'Diff.', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 287, $y + 7, 'Marks', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 322, $y + 7, 'Student Answer', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 402, $y + 7, 'Correct Answer', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 474, $y + 7, 'Status', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->cursorY = $y;
    }

    private function startNewPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = 805.0;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < 40.0) {
            $this->startNewPage();
        }
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawFilledRect(float $x, float $y, float $w, float $h, array $rgb): void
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
    private function drawStrokedFilledRect(float $x, float $y, float $w, float $h, array $fillRgb, array $strokeRgb): void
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
    private function drawText(float $x, float $y, string $text, string $font, float $size, array $rgb): void
    {
        $encoded = $this->encodePdfText($text);
        $this->currentStream .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $encoded
        );
    }

    private function encodePdfText(string $text): string
    {
        $clean = str_replace(['•', '➔', '→', '—', '–'], ['-', '->', '->', '-', '-'], $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
        if (! is_string($converted)) {
            $converted = preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? '';
        }

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $converted);
    }

    private function truncate(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($text, 'UTF-8') <= $max) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $max - 3), 'UTF-8') . '...';
    }

    private function output(): string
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
