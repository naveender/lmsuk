<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Group Assessment Report</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f7fc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 720px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <div style="background: #063080; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0 0 6px; font-size: 20px;">Group Assessment Report</h2>
            <p style="margin: 0; font-size: 13px; color: #dbeafe;">
                {{ $report['group']['display_label'] }} &mdash; {{ $report['paper']['title'] }} ({{ $report['paper']['total_questions'] }} Questions)
            </p>
        </div>

        <div style="padding: 20px 24px;">
            @if(!empty($customNote))
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px; color: #1e3a8a;">
                    <strong>Summary Note:</strong><br>
                    {{ $customNote }}
                </div>
            @endif

            <p style="margin: 0 0 14px; font-size: 13px; color: #475569;">
                <strong>Completed:</strong> {{ $report['paper']['completed_at_fmt'] }}
                &nbsp;|&nbsp;
                <strong>Total Marks:</strong> {{ $report['paper']['total_marks'] }}
            </p>

            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px;">
                <tr>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Class Average</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['avg_score'] }} / {{ $report['kpis']['max_score'] }}</div>
                        <div style="font-size: 11px; color: #059669; font-weight: bold;">{{ $report['kpis']['avg_percentage'] }}% Class Avg.</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Pass Rate</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['pass_rate'] }}%</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['kpis']['pass_subtext'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Highest / Lowest</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['highest_score'] }} / {{ $report['kpis']['lowest_score'] }}</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['kpis']['top_student_subtext'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Avg. Time Taken</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['avg_time_short'] }}</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['paper']['allocated_label'] }}</div>
                    </td>
                </tr>
            </table>

            @if(!empty($report['subject_average_performance']))
                <h4 style="margin: 0 0 8px; font-size: 14px; color: #0f172a;">Subject Average Performance</h4>
                <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px; font-size: 12px;">
                    @foreach($report['subject_average_performance'] as $sa)
                        <tr>
                            <td style="border-bottom: 1px solid #edf2f7;">{{ $sa['label'] }}</td>
                            <td align="right" style="border-bottom: 1px solid #edf2f7; font-weight: bold;">{{ $sa['percentage'] }}%</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <p style="margin: 14px 0 0; font-size: 12px; color: #64748b;">
                The complete Group Report PDF (including Score Distribution and Student Leaderboard) is attached to this email.
            </p>
        </div>
    </div>
</body>
</html>
