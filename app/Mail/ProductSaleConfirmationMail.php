<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ProductSale;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductSaleConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ProductSale $sale,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Konfirmasi Pembayaran Pesanan #' . $this->sale->id . ' - Bank Sampah',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.product-sale-confirmation',
            with: [
                'sale' => $this->sale,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
