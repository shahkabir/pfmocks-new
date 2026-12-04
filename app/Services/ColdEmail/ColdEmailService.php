<?php

namespace App\Services\ColdEmail;

use App\Mail\ColdEmail\AccountReadyMail;
use App\Models\ColdEmail\ColdEmailRecipient;
use App\Models\ColdEmail\ColdEmailSetting;
use App\Models\User;
use App\Services\Mail\Mailer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Cold email outreach: imports a CSV of email + password, creates each person as a
 * student account, and sends their login details in batches from the scheduler.
 */
class ColdEmailService
{
    public const MIN_PASSWORD = 6;
    public const MAX_PASSWORD = 100;

    public function __construct(private readonly Mailer $mailer) {}

    /**
     * Imports a CSV with an "email" and a "password" column, and an optional "name" column.
     * Emails that already have an account are skipped, so an existing student's password
     * is never changed or emailed.
     *
     * @return array{imported: int, existing_user: int, already_listed: int, duplicate_in_file: int, invalid: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, int $adminId): array
    {
        $summary = ['imported' => 0, 'existing_user' => 0, 'already_listed' => 0, 'duplicate_in_file' => 0, 'invalid' => 0, 'errors' => []];

        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('The file could not be read.');
        }

        try {
            $columns = $this->readHeader($handle);
            $seen    = [];
            $line    = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue; // blank line
                }

                $email    = strtolower(trim((string) ($row[$columns['email']] ?? '')));
                $password = trim((string) ($row[$columns['password']] ?? ''));
                $name     = isset($columns['name']) ? trim((string) ($row[$columns['name']] ?? '')) : '';

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $summary['invalid']++;
                    $this->note($summary, "Line {$line}: \"{$email}\" is not a valid email address.");
                    continue;
                }
                $length = mb_strlen($password);
                if ($length < self::MIN_PASSWORD || $length > self::MAX_PASSWORD) {
                    $summary['invalid']++;
                    $this->note($summary, "Line {$line}: the password for {$email} must be " . self::MIN_PASSWORD . '–' . self::MAX_PASSWORD . ' characters.');
                    continue;
                }
                if (isset($seen[$email])) {
                    $summary['duplicate_in_file']++;
                    continue;
                }
                $seen[$email] = true;

                if (ColdEmailRecipient::where('email', $email)->exists()) {
                    $summary['already_listed']++;
                    continue;
                }
                if (User::where('email', $email)->exists()) {
                    $summary['existing_user']++;
                    continue;
                }

                DB::transaction(function () use ($email, $password, $name, $adminId) {
                    $user = User::create([
                        'name'        => $name !== '' ? $name : $this->nameFromEmail($email),
                        'email'       => $email,
                        'password'    => $password, // hashed by the User model's cast
                        'role'        => 'user',
                        'is_verified' => true,
                    ]);

                    ColdEmailRecipient::create([
                        'name'               => $user->name,
                        'email'              => $email,
                        'password_encrypted' => Crypt::encryptString($password),
                        'user_id'            => $user->id,
                        'processed_status'   => ColdEmailRecipient::STATUS_PENDING,
                        'unsubscribe_token'  => Str::random(48),
                        'uploaded_by'        => $adminId,
                    ]);
                });

                $summary['imported']++;
            }
        } finally {
            fclose($handle);
        }

        return $summary;
    }

    /**
     * Sends one batch of pending emails. Does nothing while the sender is switched off.
     *
     * @return array{enabled: bool, sent: int, failed: int}
     */
    public function sendBatch(): array
    {
        $settings = ColdEmailSetting::current();
        if (!$settings->is_enabled) {
            return ['enabled' => false, 'sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;

        $recipients = ColdEmailRecipient::due()->orderBy('id')->limit($settings->batch_size)->get();

        foreach ($recipients as $recipient) {
            // The switch may be turned off while a batch is running.
            if (!ColdEmailSetting::current()->is_enabled) {
                break;
            }

            try {
                $ok    = $this->mailer->send($recipient->email, new AccountReadyMail($recipient, $recipient->plainPassword()));
                $error = $ok ? null : 'The mail server did not accept the message. See the application log for details.';
            } catch (\Throwable $e) {
                $ok    = false;
                $error = $e->getMessage();
                Log::error('[ColdEmail] send failed', ['recipient' => $recipient->id, 'exception' => $e->getMessage()]);
            }

            if ($ok) {
                $recipient->update([
                    'processed_status' => ColdEmailRecipient::STATUS_SENT,
                    'processed_at'     => now(),
                    'last_error'       => null,
                ]);
                $sent++;
            } else {
                $recipient->update([
                    'attempts'   => $recipient->attempts + 1,
                    'last_error' => Str::limit((string) $error, 1000),
                ]);
                $failed++;
            }
        }

        return ['enabled' => true, 'sent' => $sent, 'failed' => $failed];
    }

    public function setEnabled(bool $enabled, int $adminId): ColdEmailSetting
    {
        $settings = ColdEmailSetting::current();
        $settings->update(['is_enabled' => $enabled, 'updated_by' => $adminId]);

        return $settings;
    }

    public function setBatchSize(int $size, int $adminId): ColdEmailSetting
    {
        $settings = ColdEmailSetting::current();
        $settings->update(['batch_size' => $size, 'updated_by' => $adminId]);

        return $settings;
    }

    /**
     * Marks every recipient as not sent, so the scheduler sends to them again.
     * Unsubscribed recipients are still never sent to.
     */
    public function resetAll(): int
    {
        return ColdEmailRecipient::query()->update([
            'processed_status' => ColdEmailRecipient::STATUS_PENDING,
            'processed_at'     => null,
            'attempts'         => 0,
            'last_error'       => null,
        ]);
    }

    /** @return array{total: int, sent: int, pending: int, failed: int, unsubscribed: int} */
    public function stats(): array
    {
        $base = ColdEmailRecipient::query();

        return [
            'total'        => (clone $base)->count(),
            'sent'         => (clone $base)->where('processed_status', ColdEmailRecipient::STATUS_SENT)->count(),
            'pending'      => (clone $base)->due()->count(),
            'failed'       => (clone $base)->where('processed_status', ColdEmailRecipient::STATUS_PENDING)
                                ->where('attempts', '>=', ColdEmailRecipient::MAX_ATTEMPTS)->whereNull('unsubscribed_at')->count(),
            'unsubscribed' => (clone $base)->whereNotNull('unsubscribed_at')->count(),
        ];
    }

    public function unsubscribe(string $token): ?ColdEmailRecipient
    {
        $recipient = ColdEmailRecipient::where('unsubscribe_token', $token)->first();
        if ($recipient && !$recipient->unsubscribed_at) {
            $recipient->update(['unsubscribed_at' => now()]);
        }

        return $recipient;
    }

    /* ── Helpers ────────────────────────────────────────────────────── */

    /** @return array{email: int, password: int, name?: int} column positions */
    private function readHeader($handle): array
    {
        $header = fgetcsv($handle);
        if ($header === false) {
            throw new \InvalidArgumentException('The file is empty.');
        }

        $columns = [];
        foreach ($header as $i => $title) {
            // Strip a UTF-8 byte order mark that Excel adds to the first heading.
            $key = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $title)));
            if (in_array($key, ['email', 'password', 'name'], true) && !isset($columns[$key])) {
                $columns[$key] = $i;
            }
        }

        if (!isset($columns['email'], $columns['password'])) {
            throw new \InvalidArgumentException('The first row must contain the headings "email" and "password" ("name" is optional).');
        }

        return $columns;
    }

    private function nameFromEmail(string $email): string
    {
        $local = Str::before($email, '@');

        return Str::title(trim(preg_replace('/[._\-+0-9]+/', ' ', $local))) ?: 'Student';
    }

    /** Keeps the first few row errors for display, without flooding the page. */
    private function note(array &$summary, string $message): void
    {
        if (count($summary['errors']) < 20) {
            $summary['errors'][] = $message;
        }
    }
}
