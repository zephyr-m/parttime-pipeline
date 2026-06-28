<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyWorkReportMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public array $report)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Отчет по поиску работы за ' . $this->report['date'],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.daily-work-report',
            with: [
                'report' => $this->report,
            ],
        );
    }
}
