<?php

namespace App\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;

use App\Models\Project;
use App\Models\WebhookSource;
use App\Pipelines\Webhooks\WebhookPipeline;
use App\Handlers\Webhooks\DeduplicationHandler;
use App\Handlers\Webhooks\ValidationHandler;
use App\Handlers\Webhooks\SubscriberMatchHandler;
use App\Handlers\Webhooks\RuleEvaluationHandler;
use App\Handlers\Webhooks\NotificationDispatchHandler;

class ProcessWebhookEvent implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, Queueable;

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
     * @param  Project        $project  The project receiving the webhook
     * @param  WebhookSource  $source   The webhook source configuration
     * @param  array          $payload  The incoming webhook payload
     */
    public function __construct(
        public Project $project,
        public WebhookSource $source,
        public array $payload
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
        return 'webhook:' 
            . $this->project->id 
            . ':' . $this->source->id 
            . ':' . md5(json_encode($this->payload));
    }

    /**
     * Execute the webhook processing job.
     *
     * @return void
     */
    public function handle(): void
    {
        (new WebhookPipeline([
            DeduplicationHandler::class,
            ValidationHandler::class,
            SubscriberMatchHandler::class,
            RuleEvaluationHandler::class,
            NotificationDispatchHandler::class,
        ]))->process(
            $this->project,
            $this->source,
            $this->payload
        );
    }

    /**
     * Handle a job failure after all retry attempts are exhausted.
     *
     * @param  Throwable  $exception  The exception that caused the job to fail
     * @return void
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Webhook processing failed', [
            'project_id' => $this->project->id,
            'source_id' => $this->source->id,
            'error' => $exception->getMessage(),
        ]);
    }
}