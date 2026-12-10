<?php

namespace App\Mail;

use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewInvestorRegisteredMail extends Mailable
{
    use Queueable, SerializesModels;

    public $guest;

    public function __construct(Guest $guest)
    {
        $this->guest = $guest;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Cần duyệt] Nhà đầu tư mới đăng ký tài khoản - ' . $this->guest->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-investor-registered',
            with: [
                'guest' => $this->guest,
                'reviewUrl' => route('backend_guest_show', $this->guest->id),
                'listUrl' => route('backend_guest'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
