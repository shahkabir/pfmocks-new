<?php

namespace App\Http\Controllers\ColdEmail;

use App\Http\Controllers\Controller;
use App\Models\ColdEmail\ColdEmailRecipient;
use App\Services\ColdEmail\ColdEmailService;

/**
 * Public opt-out for cold email recipients. Opening the link shows a confirmation
 * button rather than unsubscribing at once, because mail scanners open links automatically.
 */
class UnsubscribeController extends Controller
{
    public function __construct(private readonly ColdEmailService $service) {}

    public function show(string $token)
    {
        $recipient = ColdEmailRecipient::where('unsubscribe_token', $token)->firstOrFail();

        return view('cold-email.unsubscribe', ['recipient' => $recipient, 'token' => $token, 'done' => (bool) $recipient->unsubscribed_at]);
    }

    public function confirm(string $token)
    {
        $recipient = $this->service->unsubscribe($token);
        abort_unless($recipient, 404);

        return view('cold-email.unsubscribe', ['recipient' => $recipient, 'token' => $token, 'done' => true]);
    }
}
