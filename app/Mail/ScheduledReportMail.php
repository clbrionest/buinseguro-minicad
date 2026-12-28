<?php

namespace App\Mail;

use App\Models\ScheduledReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScheduledReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var array<string, mixed> */
    public array $reportData;

    public function __construct(
        public ScheduledReport $scheduledReport,
        ?array $reportData = null
    ) {
        $this->reportData = $reportData ?? $scheduledReport->compileReportData();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Buin Seguro CAD] {$this->scheduledReport->name} ({$this->reportData['startDate']} a {$this->reportData['endDate']})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.scheduled-report',
            with: $this->reportData,
        );
    }
}
