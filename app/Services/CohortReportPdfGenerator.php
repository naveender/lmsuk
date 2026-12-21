<?php

namespace App\Services;

class CohortReportPdfGenerator extends BaseReportPdfGenerator
{
    /**
     * Render a full Cohort Performance Report payload into valid PDF 1.4 bytes.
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

        $cohort = $report['cohort'];
        $paper = $report['paper'];
        $kpis = $report['kpis'];

        // Header Banner
        $this->drawFilledRect(self::MARGIN_X, $this->cursorY - 58, self::CONTENT_WIDTH, 58, [0.024, 0.188, 0.502]);
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 22, 'Cohort Performance Report', 'F2', 16, [1, 1, 1]);
        $subLine = sprintf(
            'Cohort: %s   |   Assessment: %s (%d Questions)',
            $cohort['display_label'],
            $paper['title'],
            $paper['total_questions']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 39, $this->truncate($subLine, 92), 'F1', 9.5, [0.88, 0.93, 1.0]);
        $metaLine = sprintf(
            'Subject: %s   |   Completed: %s   |   Total Marks: %s',
            $paper['subject_label'] ?? 'All Subjects',
            $paper['completed_at_fmt'],
            $paper['total_marks']
        );
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 51, $this->truncate($metaLine, 100), 'F1', 8.5, [0.78, 0.86, 0.98]);

        $this->cursorY -= 72;

        // 4 KPI Summary Cards
        $cardGap = 8.0;
        $cardW = (self::CONTENT_WIDTH - ($cardGap * 3)) / 4.0;
        $cardH = 58.0;

        $avgSub = "{$kpis['avg_percentage']}%" . ($kpis['delta_text'] ? " ({$kpis['delta_text']} {$kpis['delta_context']})" : '');
        $kpiCards = [
            [
                'title'  => 'Cohort Average Score',
                'value'  => "{$kpis['avg_score']} / {$kpis['max_score']}",
                'sub'    => $this->truncate($avgSub, 34),
                'accent' => [0.91, 0.25, 0.28],
            ],
            [
                'title'  => 'Pass Rate',
                'value'  => "{$kpis['pass_rate']}%",
                'sub'    => $this->truncate("{$kpis['pass_subtext']} (Mark: {$kpis['pass_mark']})", 34),
                'accent' => [0.08, 0.56, 0.72],
            ],
            [
                'title'  => 'Highest / Lowest Score',
                'value'  => "{$kpis['highest_score']} / {$kpis['lowest_score']} Marks",
                'sub'    => $this->truncate("Top: {$kpis['highest_student_name']}", 34),
                'accent' => [0.85, 0.55, 0.08],
            ],
            [
                'title'  => 'Completion Rate',
                'value'  => "{$kpis['completion_rate']}%",
                'sub'    => $this->truncate($kpis['completion_subtext'], 34),
                'accent' => [0.10, 0.64, 0.36],
            ],
        ];

        foreach ($kpiCards as $i => $kc) {
            $cx = self::MARGIN_X + $i * ($cardW + $cardGap);
            $cy = $this->cursorY - $cardH;
            $this->drawStrokedFilledRect($cx, $cy, $cardW, $cardH, [0.98, 0.99, 1.0], [0.87, 0.90, 0.94]);
            $this->drawFilledRect($cx, $cy + $cardH - 3, $cardW, 3, $kc['accent']);
            $this->drawText($cx + 8, $cy + 42, $kc['title'], 'F1', 7.8, [0.42, 0.48, 0.57]);
            $this->drawText($cx + 8, $cy + 25, $this->truncate($kc['value'], 21), 'F2', 11, [0.06, 0.11, 0.25]);
            $this->drawText($cx + 8, $cy + 10, $kc['sub'], 'F1', 7.1, [0.38, 0.45, 0.54]);
        }

        $this->cursorY -= ($cardH + 14);

        // Detailed Cohort Performance Breakdowns (2x2 summary boxes)
        $scoreRanges = $report['score_range_distribution'] ?? [];
        $passFail = $report['pass_fail_breakdown'] ?? [];
        $topicMastery = $report['topic_mastery_distribution'] ?? [];
        $tiers = $report['performance_tier_breakdown']['tiers'] ?? [];

        $colW = (self::CONTENT_WIDTH - 10) / 2.0;
        $leftX = self::MARGIN_X;
        $rightX = self::MARGIN_X + $colW + 10;

        // Row 1: Score Range Distribution + Pass vs Fail & Performance Tiers
        $boxH = 104.0;
        $this->ensureSpace($boxH + 14);
        $boxY = $this->cursorY - $boxH;

        $this->drawStrokedFilledRect($leftX, $boxY, $colW, $boxH, [1, 1, 1], [0.87, 0.90, 0.94]);
        $this->drawStrokedFilledRect($rightX, $boxY, $colW, $boxH, [1, 1, 1], [0.87, 0.90, 0.94]);

        $this->drawText($leftX + 10, $this->cursorY - 15, 'Score Range Distribution', 'F2', 9.5, [0.06, 0.11, 0.25]);
        $this->drawText($rightX + 10, $this->cursorY - 15, 'Performance Tier & Pass Breakdown', 'F2', 9.5, [0.06, 0.11, 0.25]);

        foreach (array_slice($scoreRanges, 0, 5) as $idx => $sr) {
            $ry = $this->cursorY - 31 - ($idx * 14);
            $this->drawText($leftX + 10, $ry, $this->truncate($sr['label'], 22), 'F1', 8.0, [0.22, 0.29, 0.38]);
            $this->drawText($leftX + $colW - 62, $ry, sprintf('%d (%s%%)', $sr['count'], $sr['percentage']), 'F2', 8.0, [0.06, 0.11, 0.25]);
        }

        $pfText = sprintf(
            'Passed: %s%% (%d)   |   Failed / Retake: %s%% (%d)',
            $passFail['passed_pct'] ?? 0,
            $passFail['passed_count'] ?? 0,
            $passFail['failed_pct'] ?? 0,
            $passFail['failed_count'] ?? 0
        );
        $this->drawText($rightX + 10, $this->cursorY - 31, $this->truncate($pfText, 48), 'F2', 7.8, [0.10, 0.55, 0.32]);

        foreach (array_slice($tiers, 0, 4) as $idx => $tier) {
            $ry = $this->cursorY - 47 - ($idx * 13);
            $this->drawText($rightX + 10, $ry, $this->truncate("{$tier['label']} ({$tier['range_label']})", 26), 'F1', 8.0, [0.22, 0.29, 0.38]);
            $this->drawText($rightX + $colW - 58, $ry, sprintf('%d (%s%%)', $tier['count'], $tier['percentage']), 'F2', 8.0, [0.06, 0.11, 0.25]);
        }

        $this->cursorY = $boxY - 12;

        // Topic Mastery Distribution + Question Success Summary
        if (! empty($topicMastery)) {
            $tmHeight = max(56.0, 28.0 + (count($topicMastery) * 14.0));
            $this->ensureSpace($tmHeight + 12);
            $tmY = $this->cursorY - $tmHeight;
            $this->drawStrokedFilledRect(self::MARGIN_X, $tmY, self::CONTENT_WIDTH, $tmHeight, [1, 1, 1], [0.87, 0.90, 0.94]);
            $this->drawText(self::MARGIN_X + 10, $this->cursorY - 15, 'Topic Mastery Distribution', 'F2', 9.5, [0.06, 0.11, 0.25]);

            foreach ($topicMastery as $idx => $tm) {
                $ry = $this->cursorY - 30 - ($idx * 14);
                $this->drawText(self::MARGIN_X + 10, $ry, $this->truncate($tm['label'], 40), 'F1', 8.0, [0.18, 0.24, 0.34]);
                $this->drawText(self::MARGIN_X + 240, $ry, "Share: {$tm['share_pct']}%", 'F1', 8.0, [0.35, 0.42, 0.50]);
                $this->drawText(self::MARGIN_X + 320, $ry, "Mastery: {$tm['mastery_pct']}%", 'F2', 8.0, [0.06, 0.11, 0.25]);
            }

            $this->cursorY = $tmY - 12;
        }

        // Question Difficulty & Cohort Success Rate
        $questions = $report['question_analysis'] ?? [];
        if (! empty($questions)) {
            $this->ensureSpace(54);
            $this->drawText(self::MARGIN_X, $this->cursorY - 10, 'Question Difficulty & Cohort Success Rate', 'F2', 10.5, [0.06, 0.11, 0.25]);
            $this->cursorY -= 18;

            $colsPerRow = 5;
            $tileGap = 6.0;
            $tileW = (self::CONTENT_WIDTH - ($tileGap * ($colsPerRow - 1))) / $colsPerRow;
            $tileH = 38.0;

            foreach (array_chunk($questions, $colsPerRow) as $rowChunk) {
                $this->ensureSpace($tileH + 8);
                $ty = $this->cursorY - $tileH;
                foreach ($rowChunk as $cIdx => $q) {
                    $tx = self::MARGIN_X + $cIdx * ($tileW + $tileGap);
                    [$bg, $fg] = match ($q['status_tier']) {
                        'good'     => [[0.90, 0.99, 0.93], [0.08, 0.50, 0.24]],
                        'review'   => [[0.99, 0.96, 0.85], [0.70, 0.42, 0.04]],
                        'critical' => [[0.99, 0.90, 0.90], [0.72, 0.11, 0.11]],
                        default    => [[0.95, 0.96, 0.98], [0.35, 0.42, 0.50]],
                    };
                    $this->drawStrokedFilledRect($tx, $ty, $tileW, $tileH, $bg, [0.88, 0.90, 0.94]);
                    $this->drawText($tx + 6, $ty + 26, $q['q_label'], 'F2', 7.8, [0.22, 0.29, 0.38]);
                    $this->drawText($tx + 6, $ty + 14, "{$q['success_rate']}%", 'F2', 10.5, $fg);
                    $this->drawText($tx + 6, $ty + 4, $this->truncate($q['sub_label'], 17), 'F1', 6.4, $fg);
                }
                $this->cursorY = $ty - 6;
            }
            $this->cursorY -= 8;
        }

        // Student Performance Directory
        $leaderboard = $report['leaderboard'] ?? [];
        $this->ensureSpace(58);
        $this->drawText(
            self::MARGIN_X,
            $this->cursorY - 10,
            'Student Performance Directory (' . $cohort['student_count'] . ' Students)',
            'F2',
            10.5,
            [0.06, 0.11, 0.25]
        );
        $this->cursorY -= 18;
        $this->drawDirectoryHeader();

        foreach ($leaderboard as $row) {
            $rowH = 19.0;
            if ($this->cursorY - $rowH < 44) {
                $this->startNewPage();
                $this->drawText(self::MARGIN_X, $this->cursorY - 10, 'Student Performance Directory (Continued)', 'F2', 10.5, [0.06, 0.11, 0.25]);
                $this->cursorY -= 18;
                $this->drawDirectoryHeader();
            }

            $ry = $this->cursorY - $rowH;
            $this->drawStrokedFilledRect(self::MARGIN_X, $ry, self::CONTENT_WIDTH, $rowH, [1, 1, 1], [0.91, 0.93, 0.96]);

            $x = self::MARGIN_X;
            $this->drawText($x + 6, $ry + 6.5, $row['rank_display'], 'F2', 7.8, [0.06, 0.11, 0.25]);
            $this->drawText($x + 38, $ry + 6.5, $this->truncate($row['student_name'], 22), 'F2', 7.8, [0.12, 0.17, 0.26]);
            $this->drawText($x + 150, $ry + 6.5, $row['student_code'], 'F1', 7.5, [0.35, 0.42, 0.50]);
            $this->drawText($x + 208, $ry + 6.5, $row['score_display'], 'F2', 7.8, [0.10, 0.15, 0.25]);
            $this->drawText($x + 260, $ry + 6.5, $row['percentage_text'], 'F1', 7.8, [0.18, 0.24, 0.34]);
            $this->drawText($x + 308, $ry + 6.5, $this->truncate($row['subject_strengths'], 19), 'F1', 7.5, [0.18, 0.24, 0.34]);
            $this->drawText($x + 408, $ry + 6.5, $row['time_short'], 'F1', 7.5, [0.18, 0.24, 0.34]);

            [$bg, $fg] = match ($row['status_key']) {
                'passed'      => [[0.86, 0.99, 0.90], [0.08, 0.50, 0.24]],
                'failed'      => [[0.99, 0.89, 0.89], [0.72, 0.11, 0.11]],
                'in_progress' => [[0.99, 0.95, 0.78], [0.68, 0.35, 0.04]],
                default       => [[0.94, 0.95, 0.97], [0.39, 0.45, 0.55]],
            };
            $this->drawFilledRect($x + 458, $ry + 3.5, 58, 12, $bg);
            $this->drawText($x + 462, $ry + 7.0, $this->truncate($row['status_label'], 13), 'F2', 6.8, $fg);

            $this->cursorY = $ry;
        }

        if ($this->cursorY > 36) {
            $this->drawText(self::MARGIN_X, 24, 'Generated on ' . ($report['generated_at'] ?? now()->format('M d, Y')) . ' • Aspire Learners Cohort Report', 'F1', 7.5, [0.55, 0.60, 0.68]);
        }

        $this->pages[] = $this->currentStream;
    }

    private function drawDirectoryHeader(): void
    {
        $h = 19.0;
        $y = $this->cursorY - $h;
        $this->drawStrokedFilledRect(self::MARGIN_X, $y, self::CONTENT_WIDTH, $h, [0.95, 0.97, 0.99], [0.85, 0.88, 0.93]);
        $x = self::MARGIN_X;
        $this->drawText($x + 6, $y + 6.5, 'Rank', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 38, $y + 6.5, 'Student Name', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 150, $y + 6.5, 'ID', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 208, $y + 6.5, 'Score', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 260, $y + 6.5, '%', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 308, $y + 6.5, 'Subject Strengths', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 408, $y + 6.5, 'Time Taken', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->drawText($x + 462, $y + 6.5, 'Status', 'F2', 7.6, [0.28, 0.35, 0.44]);
        $this->cursorY = $y;
    }
}
