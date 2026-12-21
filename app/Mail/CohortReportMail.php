<?php

namespace App\Mail;

use App\Services\CohortReportPdfGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CohortReportMail extends Mailable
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
        $cohortName = $this->report['cohort']['name'] ?? 'Cohort';
        $paperTitle = $this->report['paper']['title'] ?? 'Assessment';

        return new Envelope(
            subject: "Cohort Performance Report: {$cohortName} - {$paperTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cohort-report',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdfBytes = CohortReportPdfGenerator::generate($this->report);
        $safeCohort = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['cohort']['name'] ?? 'Cohort')) ?: 'Cohort';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['paper']['title'] ?? 'Report')) ?: 'Report';

        return [
            Attachment::fromData(fn () => $pdfBytes, "Cohort_Report_{$safeCohort}_{$safePaper}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
