<?php

namespace App\Mail;

use App\Services\StudentReportPdfGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentReportMail extends Mailable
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
        $studentName = $this->report['student']['name'] ?? 'Student';
        $paperTitle = $this->report['paper']['title'] ?? 'Assessment';

        return new Envelope(
            subject: "Student Assessment Report: {$studentName} - {$paperTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-report',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdfBytes = StudentReportPdfGenerator::generate($this->report);
        $safeStudent = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['student']['name'] ?? 'Student')) ?: 'Student';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($this->report['paper']['title'] ?? 'Report')) ?: 'Report';

        return [
            Attachment::fromData(fn () => $pdfBytes, "Student_Report_{$safeStudent}_{$safePaper}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
