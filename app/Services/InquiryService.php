<?php

namespace App\Services;

use App\Enums\InquiryStatus;
use App\Mail\InquiryConfirmation;
use App\Mail\InquiryReceived;
use App\Models\Inquiry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Stores website inquiries and sends the notification and confirmation emails.
 * Mail failures are logged but never lose the inquiry: it is saved first.
 */
class InquiryService
{
    /**
     * @param  array{name: string, organization?: ?string, email: string, phone?: ?string, country?: ?string, service?: ?string, subject: string, message: string}  $data
     */
    public function submit(array $data, string $locale, ?string $ip, ?string $userAgent): Inquiry
    {
        $inquiry = Inquiry::create([
            ...$data,
            'locale' => $locale,
            'status' => InquiryStatus::New,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
        ]);

        $this->notifyTeam($inquiry);
        $this->confirmToVisitor($inquiry);

        return $inquiry;
    }

    /** @return list<string> */
    public function recipients(): array
    {
        $configured = setting('inquiry_email', config('site.inquiry_email'));

        return array_values(array_filter(array_map('trim', explode(',', (string) $configured)), fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)));
    }

    private function notifyTeam(Inquiry $inquiry): void
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            Log::warning('Inquiry received but no notification recipient is configured.', ['inquiry' => $inquiry->id]);

            return;
        }

        try {
            Mail::to($recipients)->locale('en')->send(new InquiryReceived($inquiry));
        } catch (Throwable $e) {
            Log::error('Failed to send inquiry notification.', ['inquiry' => $inquiry->id, 'error' => $e->getMessage()]);
        }
    }

    private function confirmToVisitor(Inquiry $inquiry): void
    {
        try {
            Mail::to($inquiry->email, $inquiry->name)->locale($inquiry->locale)->send(new InquiryConfirmation($inquiry));
        } catch (Throwable $e) {
            Log::error('Failed to send inquiry confirmation.', ['inquiry' => $inquiry->id, 'error' => $e->getMessage()]);
        }
    }
}
