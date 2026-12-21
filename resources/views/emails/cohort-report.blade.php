<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cohort Performance Report</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f7fc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 720px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <div style="background: #063080; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0 0 6px; font-size: 20px;">Cohort Performance Report</h2>
            <p style="margin: 0; font-size: 13px; color: #dbeafe;">
                {{ $report['cohort']['display_label'] }} &mdash; {{ $report['paper']['title'] }} ({{ $report['paper']['total_questions'] }} Questions)
            </p>
        </div>

        <div style="padding: 20px 24px;">
            @if(!empty($customNote))
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px; color: #1e3a8a;">
                    <strong>Note for Teachers:</strong><br>
                    {{ $customNote }}
                </div>
            @endif

            <p style="margin: 0 0 14px; font-size: 13px; color: #475569;">
                <strong>Subject:</strong> {{ $report['paper']['subject_label'] ?? 'All Subjects' }}
                &nbsp;|&nbsp;
                <strong>Completed:</strong> {{ $report['paper']['completed_at_fmt'] }}
                &nbsp;|&nbsp;
                <strong>Total Marks:</strong> {{ $report['paper']['total_marks'] }}
            </p>

            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px;">
                <tr>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Cohort Average</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['avg_score'] }} / {{ $report['kpis']['max_score'] }}</div>
                        <div style="font-size: 11px; color: #059669; font-weight: bold;">{{ $report['kpis']['avg_percentage'] }}%</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Pass Rate</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['pass_rate'] }}%</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['kpis']['pass_subtext'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Highest / Lowest</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['highest_score'] }} / {{ $report['kpis']['lowest_score'] }}</div>
                        <div style="font-size: 11px; color: #475569;">Top: {{ $report['kpis']['highest_student_name'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Completion Rate</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['completion_rate'] }}%</div>
                        <div style="font-size: 11px; color: #475569;">Avg. Time: {{ $report['kpis']['avg_time_short'] }}</div>
                    </td>
                </tr>
            </table>

            @if(!empty($report['topic_mastery_distribution']))
                <h4 style="margin: 0 0 8px; font-size: 14px; color: #0f172a;">Topic Mastery Distribution</h4>
                <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px; font-size: 12px;">
                    @foreach($report['topic_mastery_distribution'] as $tm)
                        <tr>
                            <td style="border-bottom: 1px solid #edf2f7;">{{ $tm['label'] }}</td>
                            <td align="right" style="border-bottom: 1px solid #edf2f7; font-weight: bold;">{{ $tm['mastery_pct'] }}% mastery ({{ $tm['share_pct'] }}% share)</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <p style="margin: 14px 0 0; font-size: 12px; color: #64748b;">
                The complete Cohort Performance Report PDF (including score distributions, question success rates, and the full student directory) is attached to this email.
            </p>
        </div>
    </div>
</body>
</html>
