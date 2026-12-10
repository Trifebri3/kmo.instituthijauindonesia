<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class KmoNotificationService
{
    /**
     * Kirim notifikasi real-time PWA (in-app) sekaligus email ke satu atau beberapa user.
     *
     * @param iterable<User>|User $recipients
     */
    public function notifyUsers(iterable|User $recipients, string $title, string $body, ?string $url = null, string $type = 'info'): void
    {
        $users = $recipients instanceof User ? collect([$recipients]) : collect($recipients);

        $users->filter()->unique('id')->each(function (User $user) use ($title, $body, $url, $type) {
            AppNotification::create([
                'user_id' => $user->id,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'type' => $type,
            ]);

            $this->sendEmail($user->email, $title, $body, $url);
        });
    }

    public function sendEmail(string $email, string $title, string $body, ?string $url = null): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $text = $body . ($url ? "\n\nBuka di KMO: {$url}" : '') . "\n\n— KMO Institut Hijau Indonesia";

        try {
            Mail::raw($text, fn ($m) => $m->to($email)->subject("[KMO IHI] {$title}"));
        } catch (\Throwable $e) {
            Log::warning("KMO email notification failed for {$email}: " . $e->getMessage());
        }
    }
}
