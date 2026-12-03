<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class WelcomeAndVerifyEmailNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $expiresMinutes = 60,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($this->expiresMinutes),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1(mb_strtolower((string) $notifiable->email)),
            ]
        );

        $name = (string) ($notifiable->name ?: 'Reader');

        return (new MailMessage)
            ->subject('Welcome to LearnVow (শেখার অঙ্গীকার) — Verify Your Email')
            ->greeting("Welcome to LearnVow, {$name}! (স্বাগতম!)")
            ->line('Thank you for joining LearnVow — Bangladesh’s home for Bangla & English ebooks and audiobooks.')
            ->line('LearnVow-তে স্বাগতম! আপনার অ্যাকাউন্ট থেকে যেকোনো বই কেনা বা সাবস্ক্রিপশন নেওয়ার আগে ইমেইল ভেরিফাই করা আবশ্যক।')
            ->line("**Your 6-digit verification code / আপনার ভেরিফিকেশন কোড:** `{$this->code}`")
            ->line("This code and link will expire in {$this->expiresMinutes} minutes.")
            ->action('Verify Email Address / ইমেইল ভেরিফাই করুন', $verifyUrl)
            ->line('You can either click the button above or enter the 6-digit code on the verification page.')
            ->salutation('Happy reading, The LearnVow Team (শেখার অঙ্গীকার)');
    }
}
