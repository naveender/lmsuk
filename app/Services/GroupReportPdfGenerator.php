<?php

namespace App\Services;

class GroupReportPdfGenerator extends BaseReportPdfGenerator
{
    /**
     * Render a full Group Assessment Report payload into valid PDF 1.4 bytes.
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

        $group = $report['group'];
        $paper = $report['paper'];
        $kpis = $report['kpis'];

        // Header Banner
        $this->drawFilledRect(self::MARGIN_X, $this->cursorY - 58, self::CONTENT_WIDTH, 58, [0.024, 0.188, 0.502]);
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 22, 'Group Assessment Report', 'F2', 16, [1, 1, 1]);
        $subLine = sprintf(
            '%s   |   Test: %s (%d Questions)',
            $group['display_label'],
            $paper['title'],
            $paper['total_questions']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 39, $this->truncate($subLine, 92), 'F1', 9.5, [0.88, 0.93, 1.0]);
        $metaLine = sprintf(
            'Completed: %s   |   Total Marks: %s   |   %s',
            $paper['completed_at_fmt'],
            $paper['total_marks'],
            $paper['allocated_label']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 51, $this->truncate($metaLine, 100), 'F1', 8.5, [0.78, 0.86, 0.98]);

        $this->cursorY -= 72;

        // 4 KPI Cards
        $cardGap = 8.0;
        $cardW = (self::CONTENT_WIDTH - ($cardGap * 3)) / 4.0;
        $cardH = 56.0;
        $avgSub = "{$kpis['avg_percentage']}% Class Avg." . ($kpis['delta_text'] ? " ({$kpis['delta_text']} vs Last Test)" : '');
        $kpiCards = [
            [
                'title'  => 'Class Average',
                'value'  => "{$kpis['avg_score']} / {$kpis['max_score']}",
                'sub'    => $this->truncate($avgSub, 34),
                'accent' => [0.91, 0.25, 0.28],
            ],
            [
                'title'  => 'Pass Rate',
                'value'  => "{$kpis['pass_rate']}%",
                'sub'    => $this->truncate($kpis['pass_subtext'], 34),
                'accent' => [0.08, 0.56, 0.72],
            ],
            [
                'title'  => 'Highest / Lowest',
                'value'  => "{$kpis['highest_score']} / {$kpis['lowest_score']}",
                'sub'    => $this->truncate($kpis['top_student_subtext'], 34),
                'accent' => [0.85, 0.55, 0.08],
            ],
            [
                'title'  => 'Avg. Time Taken',
                'value'  => $kpis['avg_time_short'],
                'sub'    => $paper['allocated_label'],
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
            $this->drawText($cx + 8, $cy + 10, $kc['sub'], 'F1', 7.3, [0.38, 0.45, 0.54]);
        }

        $this->cursorY -= ($cardH + 14);

        // Two-Column Breakdown: Score Distribution + Subject Average Performance
        $dist = $report['score_distribution'] ?? [];
        $subAvgs = $report['subject_average_performance'] ?? [];
        $midHeight = max(126.0, 34.0 + (max(1, count($subAvgs)) * 22.0));
        $this->ensureSpace($midHeight + 10);

        $colW = (self::CONTENT_WIDTH - 10) / 2.0;
        $leftX = self::MARGIN_X;
        $rightX = self::MARGIN_X + $colW + 10;
        $boxBottomY = $this->cursorY - $midHeight;

        $this->drawStrokedFilledRect($leftX, $boxBottomY, $colW, $midHeight, [1, 1, 1], [0.87, 0.90, 0.94]);
        $this->drawStrokedFilledRect($rightX, $boxBottomY, $colW, $midHeight, [1, 1, 1], [0.87, 0.90, 0.94]);

        $this->drawText($leftX + 10, $this->cursorY - 16, 'Score Distribution', 'F2', 10, [0.06, 0.11, 0.25]);
        $this->drawText($rightX + 10, $this->cursorY - 16, 'Subject Average Performance', 'F2', 10, [0.06, 0.11, 0.25]);

        // Draw Score Distribution bar chart
        $chartBaseY = $boxBottomY + 22.0;
        $chartMaxH = $midHeight - 54.0;
        $barCount = max(1, count($dist));
        $slotW = ($colW - 24.0) / $barCount;
        $barW = min(30.0, $slotW * 0.62);

        // Gridline baseline
        $this->drawFilledRect($leftX + 12.0, $chartBaseY, $colW - 24.0, 0.6, [0.87, 0.90, 0.94]);

        foreach ($dist as $idx => $bucket) {
            $bx = $leftX + 12.0 + ($idx * $slotW) + (($slotW - $barW) / 2.0);
            $bh = $bucket['count'] > 0 ? max(4.0, $chartMaxH * ($bucket['height_pct'] / 100.0)) : 2.0;
            $barColor = $bucket['count'] > 0 ? [0.114, 0.431, 0.949] : [0.90, 0.93, 0.96];
            $this->drawFilledRect($bx, $chartBaseY, $barW, $bh, $barColor);
            $this->drawText($bx + ($barW / 2.0) - 3.0, $chartBaseY + $bh + 4.0, (string) $bucket['count'], 'F2', 8, [0.06, 0.11, 0.25]);
            $this->drawText($bx + 1.0, $chartBaseY - 11.0, $this->truncate($bucket['label'], 8), 'F1', 7.3, [0.38, 0.45, 0.54]);
        }

        // Draw Subject Average Performance bars
        $rowY = $this->cursorY - 34;
        if (empty($subAvgs)) {
            $this->drawText($rightX + 10, $rowY, 'No subject performance data recorded.', 'F1', 8.5, [0.45, 0.52, 0.60]);
        } else {
            foreach ($subAvgs as $idx => $sa) {
                $ry = $rowY - ($idx * 22);
                $this->drawText($rightX + 10, $ry, $this->truncate($sa['label'], 34), 'F1', 8.2, [0.18, 0.24, 0.34]);
                $barColor = $sa['percentage'] >= 75 ? [0.09, 0.64, 0.35] : ($sa['percentage'] >= 60 ? [0.92, 0.55, 0.12] : [0.90, 0.24, 0.26]);
                $this->drawText($rightX + $colW - 30, $ry, $sa['percentage'] . '%', 'F2', 8.2, $barColor);
                $barW = $colW - 22.0;
                $this->drawFilledRect($rightX + 10, $ry - 8, $barW, 5.0, [0.92, 0.94, 0.96]);
                $fillW = max(2.0, $barW * ($sa['percentage'] / 100.0));
                $this->drawFilledRect($rightX + 10, $ry - 8, $fillW, 5.0, $barColor);
            }
        }

        $this->cursorY = $boxBottomY - 14;

        // Leaderboard Table
        $leaderboard = $report['leaderboard'] ?? [];
        $this->ensureSpace(58);
        $this->drawText(
            self::MARGIN_X,
            $this->cursorY - 10,
            'Student Leaderboard & Breakdown (' . $group['student_count'] . ' Students)',
            'F2',
            11,
            [0.06, 0.11, 0.25]
        );
        $this->cursorY -= 20;

        $this->drawLeaderboardHeader();

        foreach ($leaderboard as $row) {
            $rowH = 20.0;
            if ($this->cursorY - $rowH < 44) {
                $this->startNewPage();
                $this->drawText(self::MARGIN_X, $this->cursorY - 10, 'Student Leaderboard & Breakdown (Continued)', 'F2', 10.5, [0.06, 0.11, 0.25]);
                $this->cursorY -= 18;
                $this->drawLeaderboardHeader();
            }

            $ry = $this->cursorY - $rowH;
            $this->drawStrokedFilledRect(self::MARGIN_X, $ry, self::CONTENT_WIDTH, $rowH, [1, 1, 1], [0.91, 0.93, 0.96]);

            $x = self::MARGIN_X;
            $this->drawText($x + 6, $ry + 7, $row['rank_display'], 'F2', 8, [0.06, 0.11, 0.25]);
            $this->drawText($x + 42, $ry + 7, $this->truncate($row['student_name'], 26), 'F2', 8, [0.12, 0.17, 0.26]);
            $this->drawText($x + 178, $ry + 7, $row['student_code'], 'F1', 7.8, [0.35, 0.42, 0.50]);
            $this->drawText($x + 245, $ry + 7, $row['score_display'], 'F2', 8, [0.10, 0.15, 0.25]);
            $this->drawText($x + 305, $ry + 7, $row['percentage_text'], 'F1', 8, [0.18, 0.24, 0.34]);
            $this->drawText($x + 360, $ry + 7, $row['accuracy_text'], 'F1', 8, [0.18, 0.24, 0.34]);
            $this->drawText($x + 408, $ry + 7, $row['time_short'], 'F1', 7.8, [0.18, 0.24, 0.34]);

            [$bg, $fg] = match ($row['status_key']) {
                'passed'      => [[0.86, 0.99, 0.90], [0.08, 0.50, 0.24]],
                'failed'      => [[0.99, 0.89, 0.89], [0.72, 0.11, 0.11]],
                'in_progress' => [[0.99, 0.95, 0.78], [0.68, 0.35, 0.04]],
                default       => [[0.94, 0.95, 0.97], [0.39, 0.45, 0.55]],
            };
            $this->drawFilledRect($x + 462, $ry + 4, 54, 12, $bg);
            $this->drawText($x + 466, $ry + 7.5, $this->truncate($row['status_label'], 12), 'F2', 7.0, $fg);

            $this->cursorY = $ry;
        }

        if ($this->cursorY > 36) {
            $this->drawText(self::MARGIN_X, 24, 'Generated on ' . ($report['generated_at'] ?? now()->format('M d, Y')) . ' • Aspire Learners Admin Report', 'F1', 7.5, [0.55, 0.60, 0.68]);
        }

        $this->pages[] = $this->currentStream;
    }

    private function drawLeaderboardHeader(): void
    {
        $h = 20.0;
        $y = $this->cursorY - $h;
        $this->drawStrokedFilledRect(self::MARGIN_X, $y, self::CONTENT_WIDTH, $h, [0.95, 0.97, 0.99], [0.85, 0.88, 0.93]);
        $x = self::MARGIN_X;
        $this->drawText($x + 6, $y + 7, 'Rank', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 42, $y + 7, 'Student Name', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 178, $y + 7, 'Student ID', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 245, $y + 7, 'Score', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 305, $y + 7, 'Percentage', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 360, $y + 7, 'Accuracy', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 408, $y + 7, 'Time Taken', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->drawText($x + 466, $y + 7, 'Status', 'F2', 7.8, [0.28, 0.35, 0.44]);
        $this->cursorY = $y;
    }
}
