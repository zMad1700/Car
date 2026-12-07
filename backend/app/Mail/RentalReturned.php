<?php

namespace App\Mail;

use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RentalReturned extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rental $rental)
    {
        $this->rental->loadMissing(['booking.customer', 'booking.vehicle.category', 'booking.payments']);
    }

    public function envelope(): Envelope
    {
        $ref = $this->rental->booking?->reference_code ?? "#{$this->rental->id}";

        return new Envelope(
            subject: "Car Rental Vehicle Returned - Thank You! ({$ref})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.rental-returned',
            with: [
                'rental' => $this->rental,
                'booking' => $this->rental->booking,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
