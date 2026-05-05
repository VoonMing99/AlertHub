<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\AlertMetrics\SubscriberResolver;
use App\AlertMetrics\MetricsAggregator;
use App\AlertMetrics\DigestScheduler;
use App\AlertMetrics\EngagementScorer;
use App\AlertMetrics\Events\DigestScheduled;

// Controller
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\WebhookSourceController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\AlertRuleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WebhookController;

Route::middleware('org')->group(function () {
    Route::apiResource('projects', ProjectController::class);

    Route::prefix('projects/{id}')->group(function () {
        Route::apiResource('subscribers', SubscriberController::class);
        Route::apiResource('notifications', NotificationController::class);
        Route::apiResource('alert-rules', AlertRuleController::class);
        Route::apiResource('webhook-sources', WebhookSourceController::class);

    });
});

Route::post('/webhooks/{project_uuid}/{source_key}', [WebhookController::class, 'handle']);