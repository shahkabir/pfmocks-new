<?php

namespace App\Mail\ColdEmail;

use App\Models\ColdEmail\ColdEmailRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * "Your account is ready" email with login details. Sent as both HTML and plain text,
 * with a List-Unsubscribe header, which mail providers look for on bulk mail.
 */
class AccountReadyMail extends Mailable
{
    use Queueable;

    public function __construct(
        public ColdEmailRecipient $recipient,
        public string             $password,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ' . config('app.name') . ' account is ready');
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<' . $this->unsubscribeUrl() . '>',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cold-email.account-ready',
            text: 'emails.cold-email.account-ready-text',
            with: [
                'name'           => $this->recipient->name,
                'email'          => $this->recipient->email,
                'password'       => $this->password,
                'loginUrl'       => route('login'),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                'appName'        => config('app.name'),
            ],
        );
    }

    private function unsubscribeUrl(): string
    {
        return route('cold-email.unsubscribe', $this->recipient->unsubscribe_token);
    }
}
