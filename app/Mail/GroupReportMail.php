<?php

namespace App\Mail;

use App\Services\GroupReportPdfGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GroupReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        public array $report,
        public ?string $customNote = null
    ) {
    }

    public function envelope(): Envelope
    {
        $groupName = $this->report['group']['name'] ?? 'Group';
        $paperTitle = $this->report['paper']['title'] ?? 'Assessment';

        return new Envelope(
            subject: "Group Assessment Report: {$groupName} - {$paperTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.group-report',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdfBytes = GroupReportPdfGenerator::generate($this->report);
        $safeGroup = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['group']['name'] ?? 'Group')) ?: 'Group';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['paper']['title'] ?? 'Report')) ?: 'Report';

        return [
            Attachment::fromData(fn () => $pdfBytes, "Group_Report_{$safeGroup}_{$safePaper}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
