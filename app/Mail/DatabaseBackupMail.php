<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DatabaseBackupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $backupPath,
        public readonly string $backupTime,
        public readonly string $backupSize,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Backup Database TB Ade Pasir - '.$this->backupTime,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.database-backup',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->backupPath)
                ->as(basename($this->backupPath)),
        ];
    }
}
