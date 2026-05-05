<?php

namespace App\Jobs;

use Throwable;
use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNotification implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of retry attempts before the job is marked as failed.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Backoff delays, in seconds, between retry attempts.
     *
     * @var array<int, int>
     */
    public array $backoff = [5, 15, 30];

    /**
     * Number of seconds the unique job lock should be held.
     *
     * @var int
     */
    public int $uniqueFor = 10;

    /**
     * Create a new job instance.
     *
     * @param  Notification  $notification  The notification to deliver
     */
    public function __construct(
        public Notification $notification
    ) {}

    /**
     * Get the unique ID for the job.
     *
     * Used by ShouldBeUnique to prevent duplicate webhook jobs
     * for the same project, source, and payload.
     *
     * @return string
     */
    public function uniqueId(): string
    {
        return 'notification:' . $this->notification->id;
    }

    /**
     * Execute the notification delivery job.
     *
     * @throws \Exception
     * @return void
     */
    public function handle(): void
    {
        match ($this->notification->channel) {
            'email' => $this->sendEmail(),
            'webhook' => $this->sendWebhook(),
            default => throw new \Exception('Unknown channel: ' . $this->notification->channel),
        };

        $this->notification->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Send the notification via email.
     *
     * Currently implemented as a placeholder for future mail integration.
     *
     * @return void
     */
    private function sendEmail(): void
    {
        // placeholder (you can integrate Mail later)
        Log::info('Sending email notification', [
            'subject' => $this->notification->subject,
            'body' => $this->notification->body,
        ]);

        // Example:
        // Mail::to($this->notification->subscriber->email)->send(...)
    }

    /**
     * Send the notification via webhook.
     *
     * Currently implemented as a placeholder for future outbound webhook delivery.
     *
     * @return void
     */
    private function sendWebhook(): void
    {
        // placeholder (you can integrate Mail later)
        Log::info('Sending email notification', [
            'subject' => $this->notification->subject,
            'body' => $this->notification->body,
        ]);

        // Example:
        // $payload = json_decode($this->notification->payload, true);

        // // Example webhook endpoint stored in your system (optional)
        // $url = $payload['callback_url'] ?? null;

        // if (! $url) {
        //     throw new \Exception('Missing webhook callback URL');
        // }

        // $response = Http::post($url, [
        //     'subject' => $this->notification->subject,
        //     'body' => $this->notification->body,
        //     'data' => $payload,
        // ]);

        // if (! $response->successful()) {
        //     throw new \Exception('Webhook failed with status ' . $response->status());
        // }
    }

    /**
     * Handle a job failure after all retry attempts are exhausted.
     *
     * @param  Throwable  $exception  The exception that caused the job to fail
     * @return void
     */
    public function failed(Throwable $exception): void
    {
        Log::error('SendNotification permanently failed', [
            'notification_id' => $this->notification->id,
            'channel' => $this->notification->channel,
            'error' => $exception->getMessage(),
        ]);

        $this->notification->update([
            'status' => 'failed',
            'failed_at' => now(),
        ]);
    }
}