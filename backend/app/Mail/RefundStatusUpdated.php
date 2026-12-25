<?php

namespace App\Mail;

use App\Models\RefundRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RefundStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RefundRequest $refundRequest
    ) {
        $this->refundRequest->loadMissing(['booking.customer', 'booking.vehicle', 'payment', 'reviewer']);
    }

    public function envelope(): Envelope
    {
        $ref = $this->refundRequest->booking?->reference_code ?? 'BOOKING';
        $statusText = $this->refundRequest->status === 'approved' ? 'Approved' : 'Update';

        return new Envelope(
            subject: "Car Rental Refund {$statusText} - {$ref}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.refund-status',
            with: [
                'refund' => $this->refundRequest,
                'booking' => $this->refundRequest->booking,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
