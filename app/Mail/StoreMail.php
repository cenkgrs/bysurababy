<?php

namespace App\Mail;

use App\Models\Bookings;
use Illuminate\Mail\Mailable;

/** Mağazanın bütün e-postaları aynı şablonu kullanır: başlık, metin, isteğe bağlı düğme ve sipariş özeti. */
class StoreMail extends Mailable
{
    /** @param string[] $lines */
    public function __construct(
        public string $title,
        public array $lines,
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
        public ?Bookings $booking = null,
    ) {}

    public function build(): self
    {
        return $this->subject($this->title.' - '.setting('store_name'))->view('emails.store');
    }
}
