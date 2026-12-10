<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use App\Services\CodReminderService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodReminderMail extends Mailable
{
    public function __construct(
        public Transaction $transaction,
        public User $recipient,
        public ?User $other,
        public string $itemLabel,
        public string $tip,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pengingat: COD '.CodReminderService::dayLabel($this->transaction).' pukul '.$this->transaction->scheduled_at->format('H.i'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cod-reminder',
            text: 'emails.cod-reminder-text',
            with: [
                'day' => CodReminderService::dayLabel($this->transaction),
                'date' => $this->transaction->scheduled_at->locale('id')->translatedFormat('l, j F Y'),
                'time' => $this->transaction->scheduled_at->format('H.i'),
                'place' => $this->transaction->meetingPoint?->point_name ?? 'Titik COD',
                'url' => route('transactions.show', $this->transaction),
            ],
        );
    }
}
