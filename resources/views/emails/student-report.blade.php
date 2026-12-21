<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Individual Student Report</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f7fc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 700px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <div style="background: #063080; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0 0 6px; font-size: 20px;">Individual Student Report</h2>
            <p style="margin: 0; font-size: 13px; color: #dbeafe;">
                {{ $report['student']['name'] }} ({{ $report['student']['class_label'] }} &bull; {{ $report['student']['code'] }})
                &mdash; {{ $report['paper']['title'] }}
            </p>
        </div>

        <div style="padding: 20px 24px;">
            @if(!empty($customNote))
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px; color: #1e3a8a;">
                    <strong>Note from Instructor:</strong><br>
                    {{ $customNote }}
                </div>
            @endif

            <p style="margin: 0 0 14px; font-size: 13px; color: #475569;">
                <strong>{{ $report['attempt']['completed_label'] }}:</strong> {{ $report['attempt']['completed_at_fmt'] }}
                &nbsp;|&nbsp;
                <strong>Time Taken:</strong> {{ $report['attempt']['time_long'] }}
            </p>

            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px;">
                <tr>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Total Score</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['score_earned'] }} / {{ $report['kpis']['score_max'] }}</div>
                        <div style="font-size: 12px; color: #059669; font-weight: bold;">{{ $report['kpis']['score_percentage'] }}% ({{ $report['kpis']['status_badge'] }})</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Accuracy</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['accuracy_percentage'] }}%</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['kpis']['accuracy_summary'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Percentile Rank</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['kpis']['percentile_ordinal'] }}</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['kpis']['rank_subtext'] }}</div>
                    </td>
                    <td width="25%" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                        <div style="font-size: 11px; color: #64748b;">Time Taken</div>
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $report['attempt']['time_short'] }}</div>
                        <div style="font-size: 11px; color: #475569;">{{ $report['paper']['allocated_label'] }}</div>
                    </td>
                </tr>
            </table>

            @if(!empty($report['subject_topic_breakdown']))
                <h4 style="margin: 0 0 8px; font-size: 14px; color: #0f172a;">Performance by Subject &amp; Topic</h4>
                <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px; font-size: 12px;">
                    @foreach($report['subject_topic_breakdown'] as $st)
                        <tr>
                            <td style="border-bottom: 1px solid #edf2f7;">{{ $st['label'] }}</td>
                            <td align="right" style="border-bottom: 1px solid #edf2f7; font-weight: bold;">{{ $st['percentage'] }}% ({{ $st['earned'] }}/{{ $st['max'] }})</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <p style="margin: 14px 0 0; font-size: 12px; color: #64748b;">
                The complete question-by-question PDF report is attached to this email.
            </p>
        </div>
    </div>
</body>
</html>
