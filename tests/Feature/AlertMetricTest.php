<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

use App\Models\Organization;
use App\Models\Project;
use App\Models\Subscriber;
use App\Models\AlertRule;
use App\Models\Notification;
use App\Models\WebhookSource;

use App\Jobs\ProcessWebhookEvent;
use App\Jobs\SendNotification;
use App\Events\NotificationCreated;
use App\Listeners\UpdateSubscriberStats;
use App\Listeners\CheckEscalation;
use App\AlertMetrics\EngagementScorer;
use App\AlertMetrics\MetricsAggregator;

class AlertMetricTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(Organization $org): array
    {
        return [
            'Authorization' => 'Bearer '.$org->api_token,
            'Accept' => 'application/json',
        ];
    }

    private function createOrg(array $attributes = []): Organization
    {
        return Organization::factory()->create(array_merge([
            'api_token' => bin2hex(random_bytes(16)),
        ], $attributes));
    }

    public function test_requires_bearer_token(): void
    {
        $this->getJson('/api/projects')
            ->assertStatus(401)
            ->assertJson([
                'error' => 'NO_TOKEN',
            ]);
    }

    public function test_lists_only_current_organization_projects(): void
    {
        $orgA = $this->createOrg();
        $orgB = $this->createOrg();

        $projectA = Project::factory()->create([
            'organization_id' => $orgA->id,
            'name' => 'Org A Project',
        ]);

        Project::factory()->create([
            'organization_id' => $orgB->id,
            'name' => 'Org B Project',
        ]);

        $this->getJson('/api/projects', $this->authHeaders($orgA))
            ->assertOk()
            ->assertJsonFragment([
                'name' => $projectA->name,
            ])
            ->assertJsonMissing([
                'name' => 'Org B Project',
            ]);
    }

    public function test_cannot_access_project_from_another_organization(): void
    {
        $orgA = $this->createOrg();
        $orgB = $this->createOrg();

        $projectB = Project::factory()->create([
            'organization_id' => $orgB->id,
        ]);

        $this->getJson("/api/projects/{$projectB->id}", $this->authHeaders($orgA))
            ->assertNotFound();
    }

    public function test_create_project_belongs_to_current_organization(): void
    {
        $org = $this->createOrg();

        $this->postJson('/api/projects', [
            'name' => 'New Project',
            'description' => 'Test project',
        ], $this->authHeaders($org))
            ->assertCreated()
            ->assertJsonFragment([
                'name' => 'New Project',
            ]);

        $this->assertDatabaseHas('projects', [
            'organization_id' => $org->id,
            'name' => 'New Project',
        ]);
    }

    public function test_project_show_loads_allowed_includes_only(): void
    {
        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        Subscriber::factory()->create([
            'project_id' => $project->id,
        ]);

        AlertRule::factory()->create([
            'project_id' => $project->id,
        ]);

        $this->getJson(
            "/api/projects/{$project->id}?includes=subscribers,alertRules,organization",
            $this->authHeaders($org)
        )
            ->assertOk()
            ->assertJsonStructure([
                'subscribers',
                'alert_rules',
            ])
            ->assertJsonMissingPath('organization');
    }

    public function test_notifications_can_be_filtered(): void
    {
        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
        ]);

        Notification::factory()->create([
            'project_id' => $project->id,
            'subscriber_id' => $subscriber->id,
            'status' => 'pending',
            'channel' => 'email',
        ]);

        Notification::factory()->create([
            'project_id' => $project->id,
            'subscriber_id' => $subscriber->id,
            'status' => 'sent',
            'channel' => 'webhook',
        ]);

        $this->getJson(
            "/api/projects/{$project->id}/notifications?status=pending&channel=email",
            $this->authHeaders($org)
        )
            ->assertOk()
            ->assertJsonFragment([
                'status' => 'pending',
                'channel' => 'email',
            ])
            ->assertJsonMissing([
                'status' => 'sent',
                'channel' => 'webhook',
            ]);
    }

    public function test_webhook_endpoint_dispatches_processing_job(): void
    {
        Bus::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'github-main',
            'source_type' => 'github',
            'is_active' => true,
            'signing_secret' => null,
        ]);

        $payload = $this->githubPayload();

        $this->postJson("/api/webhooks/{$project->uuid}/{$source->source_key}", $payload)
            ->assertAccepted()
            ->assertJson([
                'message' => 'Accepted',
            ]);

        Bus::assertDispatched(ProcessWebhookEvent::class);
    }

    public function test_webhook_endpoint_rejects_invalid_signature(): void
    {
        Bus::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'stripe-main',
            'source_type' => 'stripe',
            'is_active' => true,
            'signing_secret' => 'secret',
        ]);

        $this->withHeaders([
            'X-Signature' => 'bad-signature',
        ])->postJson("/api/webhooks/{$project->uuid}/{$source->source_key}", $this->stripePayload())
            ->assertStatus(401)
            ->assertJson([
                'code' => 'INVALID_SIGNATURE',
            ]);

        Bus::assertNotDispatched(ProcessWebhookEvent::class);
    }
    
    public function test_duplicate_webhook_is_ignored(): void
    {
        Queue::fake();
        Cache::flush();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'github-main',
            'source_type' => 'github',
            'is_active' => true,
        ]);

        Subscriber::factory()->create([
            'project_id' => $project->id,
            'email' => 'jane@example.com',
            'external_id' => 'janedev',
        ]);

        AlertRule::factory()->create([
            'project_id' => $project->id,
            'name' => 'GitHub main branch push',
            'source_type' => 'github',
            'event_type' => 'push',
            'conditions' => [
                'payload.ref' => 'refs/heads/main',
            ],
            'action' => 'notify',
            'priority' => 'medium',
            'is_active' => true,
        ]);

        $payload = $this->githubPayload();

        (new ProcessWebhookEvent($project, $source, $payload))->handle();
        (new ProcessWebhookEvent($project, $source, $payload))->handle();

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_invalid_payload_stops_pipeline(): void
    {
        Queue::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'github-main',
            'source_type' => 'github',
            'is_active' => true,
        ]);

        AlertRule::factory()->create([
            'project_id' => $project->id,
            'source_type' => 'github',
            'event_type' => 'push',
            'conditions' => [],
            'action' => 'notify',
            'priority' => 'medium',
            'is_active' => true,
        ]);

        $invalidPayload = [
            'event_type' => 'push',
            'source' => 'github',
            'payload' => [
                // missing repository, sender, commits, ref
            ],
        ];

        (new ProcessWebhookEvent($project, $source, $invalidPayload))->handle();

        $this->assertDatabaseCount('notifications', 0);

        Queue::assertNotPushed(SendNotification::class);
    }

    public function test_subscriber_created_from_monitoring_payload_external_id(): void
    {
        Queue::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'monitoring-main',
            'source_type' => 'monitoring',
            'is_active' => true,
        ]);

        AlertRule::factory()->create([
            'project_id' => $project->id,
            'source_type' => 'monitoring',
            'event_type' => 'alert.triggered',
            'conditions' => [
                'payload.service' => 'api-gateway',
            ],
            'action' => 'notify',
            'priority' => 'critical',
            'is_active' => true,
        ]);

        $payload = $this->monitoringPayload();

        unset($payload['payload']['contact']['email']);

        (new ProcessWebhookEvent($project, $source, $payload))->handle();
        (new ProcessWebhookEvent($project, $source, $payload))->handle();

        $this->assertDatabaseHas('subscribers', [
            'project_id' => $project->id,
            'external_id' => 'ops-team',
        ]);

        $this->assertSame(1, Subscriber::where('project_id', $project->id)
            ->where('external_id', 'ops-team')
            ->count());
    }

    public function test_matching_alert_rule_creates_notification(): void
    {
        Queue::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'github-main',
            'source_type' => 'github',
            'is_active' => true,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
            'email' => 'jane@example.com',
            'external_id' => 'janedev',
        ]);

        $rule = AlertRule::factory()->create([
            'project_id' => $project->id,
            'name' => 'GitHub main branch push',
            'source_type' => 'github',
            'event_type' => 'push',
            'conditions' => [
                'payload.ref' => 'refs/heads/main',
            ],
            'action' => 'notify',
            'priority' => 'medium',
            'is_active' => true,
        ]);

        (new ProcessWebhookEvent(
            $project,
            $source,
            $this->githubPayload()
        ))->handle();

        $this->assertDatabaseHas('notifications', [
            'project_id' => $project->id,
            'subscriber_id' => $subscriber->id,
            'alert_rule_id' => $rule->id,
            'status' => 'pending',
            'channel' => 'webhook',
        ]);

        Queue::assertPushed(SendNotification::class);
    }

    public function test_digest_rule_keeps_notification_pending_and_does_not_send_immediately(): void
    {
        Queue::fake();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'monitoring-main',
            'source_type' => 'monitoring',
            'is_active' => true,
        ]);

        AlertRule::factory()->create([
            'project_id' => $project->id,
            'source_type' => 'monitoring',
            'event_type' => 'alert.triggered',
            'conditions' => [
                "payload.service" => "api-gateway"
            ],
            'action' => 'digest',
            'is_active' => true,
        ]);

        (new ProcessWebhookEvent(
            $project,
            $source,
            $this->monitoringPayload()
        ))->handle();


        $this->assertDatabaseHas('notifications', [
            'project_id' => $project->id,
            'status' => 'pending',
        ]);

        Queue::assertNotPushed(SendNotification::class);
    }

    public function test_notification_created_updates_subscriber_stats(): void
    {
        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
            'external_id' => 'janedev',
            'notification_count' => 0,
            'last_notified_at' => null,
        ]);

        $notification = Notification::factory()->create([
            'subscriber_id' => $subscriber->id,
            'project_id' => $subscriber->project_id,
        ]);

        app(UpdateSubscriberStats::class)->handle(
            new NotificationCreated($notification)
        );

        $subscriber->refresh();

        $this->assertEquals(1, $subscriber->notification_count);
        $this->assertNotNull($subscriber->last_notified_at);
    }

    public function test_notification_created_escalates_after_threshold(): void
    {
        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $source = WebhookSource::factory()->create([
            'project_id' => $project->id,
            'source_key' => 'github-main',
            'source_type' => 'github',
            'is_active' => true,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
            'email' => 'jane@example.com',
            'external_id' => 'janedev',
        ]);

        Notification::factory()
            ->count(5)
            ->create([
                'project_id' => $subscriber->project_id,
                'subscriber_id' => $subscriber->id,
                'created_at' => now()->subMinutes(10),
            ]);

        $notification = Notification::factory()->create([
            'project_id' => $subscriber->project_id,
            'subscriber_id' => $subscriber->id,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        app(CheckEscalation::class)->handle(
            new NotificationCreated($notification)
        );

        $notification->refresh();

        $this->assertEquals('escalated', $notification->status);
    }

    public function test_metrics_daily_count_is_scoped_to_project(): void
    {
        $org = $this->createOrg();

        $projectA = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $projectB = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $subscriberA = Subscriber::factory()->create([
            'project_id' => $projectA->id,
            'email' => 'jane@example.com',
            'external_id' => 'janedev',
        ]);

        $subscriberB = Subscriber::factory()->create([
            'project_id' => $projectB->id,
            'email' => 'ops@example.com',
            'external_id' => 'ops-team',
        ]);

        Notification::factory()->count(2)->create([
            'project_id' => $projectA->id,
            'subscriber_id' => $subscriberA->id,
            'created_at' => now()->setDate(2026, 4, 29)->setTime(10, 0),
        ]);

        Notification::factory()->count(3)->create([
            'project_id' => $projectB->id,
            'subscriber_id' => $subscriberB->id,
            'created_at' => now()->setDate(2026, 4, 29)->setTime(10, 0),
        ]);

        Notification::factory()->create([
            'project_id' => $projectA->id,
            'subscriber_id' => $subscriberA->id,
            'created_at' => now()->setDate(2026, 4, 28)->setTime(10, 0),
        ]);

        $count = app(MetricsAggregator::class)
            ->getDailyAlertCount($projectA->id, '2026-04-29');

        $this->assertSame(2, $count);
    }

    public function test_engagement_score_cache_is_separated_by_context(): void
    {
        Cache::flush();

        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
            'notification_count' => 20,
            'last_notified_at' => now(),
        ]);

        Notification::factory()->count(5)->create([
            'project_id' => $subscriber->project_id,
            'subscriber_id' => $subscriber->id,
            'created_at' => now()->subDays(2),
        ]);

        $scorer = app(EngagementScorer::class);

        $realtime = $scorer->calculateScore($subscriber->id, 'realtime');
        $digest = $scorer->calculateScore($subscriber->id, 'digest');

        $this->assertTrue(Cache::has("engagement::{$subscriber->id}::realtime"));
        $this->assertTrue(Cache::has("engagement::{$subscriber->id}::digest"));

        $this->assertNotEquals($realtime, $digest);
        $this->assertEquals($realtime, $scorer->calculateScore($subscriber->id, 'realtime'));
    }

    public function test_send_notification_unique_id_uses_notification_id(): void
    {
        $org = $this->createOrg();

        $project = Project::factory()->create([
            'organization_id' => $org->id,
        ]);

        $subscriber = Subscriber::factory()->create([
            'project_id' => $project->id,
            'external_id' => 'janedev',
        ]);

        $notification = Notification::factory()->create([
            'subscriber_id' => $subscriber->id,
            'project_id' => $subscriber->project_id,
        ]);

        $job = new SendNotification($notification);

        $this->assertEquals(
            'notification:'.$notification->id,
            $job->uniqueId()
        );
    }

    private function githubPayload(): array
    {
        return [
            'event_type' => 'push',
            'source' => 'github',
            'payload' => [
                'ref' => 'refs/heads/main',
                'commits' => [
                    [
                        'id' => 'abc123',
                        'message' => 'Deploy hotfix for payment processing',
                        'author' => [
                            'name' => 'Jane Dev',
                            'email' => 'jane@example.com',
                        ],
                        'timestamp' => '2024-01-15T10:30:00Z',
                    ],
                ],
                'repository' => [
                    'full_name' => 'acme/payment-service',
                ],
                'sender' => [
                    'login' => 'janedev',
                    'email' => 'jane@example.com',
                ],
            ],
        ];
    }

    private function stripePayload(): array
    {
        return [
            'event_type' => 'payment_intent.payment_failed',
            'source' => 'stripe',
            'payload' => [
                'id' => 'pi_3abc123',
                'amount' => 5000,
                'currency' => 'usd',
                'customer' => [
                    'id' => 'cus_xyz',
                    'email' => 'customer@example.com',
                ],
                'last_payment_error' => [
                    'code' => 'card_declined',
                    'message' => 'Your card was declined.',
                ],
                'metadata' => [
                    'order_id' => 'ORD-12345',
                ],
            ],
        ];
    }

    private function monitoringPayload(): array
    {
        return [
            'event_type' => 'alert.triggered',
            'source' => 'monitoring',
            'payload' => [
                'alert_id' => 'mon-789',
                'severity' => 'critical',
                'service' => 'api-gateway',
                'message' => 'Response time exceeded 5s threshold',
                'metric_value' => 7.2,
                'threshold' => 5.0,
                'triggered_at' => '2024-01-15T10:30:00Z',
                'contact' => [
                    'email' => 'ops-team@example.com',
                    'external_id' => 'ops-team',
                ],
            ],
        ];
    }
}