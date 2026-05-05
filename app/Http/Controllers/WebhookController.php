<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Jobs\ProcessWebhookEvent;
use App\Models\Project;
use App\Models\WebhookSource;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    /**
     * Handle incoming webhook request.
     *
     * @param  Request  $request        The incoming HTTP request
     * @param  string   $project_uuid   The project UUID
     * @param  string   $source_key     The webhook source key
     * @return JsonResponse             JSON response indicating acceptance or failure
     */
    public function handle(Request $request, string $project_uuid, string $source_key)
    {
        $project = Project::where('uuid', $project_uuid)->first();

        if (! $project) {
            return response()->json([
                'message' => 'Project not found',
                'code' => 'NOT_FOUND'
            ], 404);
        }

        $source = WebhookSource::where('project_id', $project->id)
            ->where('source_key', $source_key)
            ->where('is_active', true)
            ->first();

        if (! $source) {
            return response()->json([
                'message' => 'Webhook source not found or inactive',
                'code' => 'SOURCE_NOT_FOUND'
            ], 404);
        }

        // signature verification
        if ($source->signing_secret) {
            $signature = $request->header('X-Signature');

            if (! $this->verifySignature($request->getContent(), $signature, $source->signing_secret)) {
                return response()->json([
                    'message' => 'Invalid signature',
                    'code' => 'INVALID_SIGNATURE'
                ], 401);
            }
        }

        ProcessWebhookEvent::dispatch(
            $project,
            $source,
            $request->all()
        );

        return response()->json([
            'message' => 'Accepted'
        ], 202);
    }

    /**
     * Verify webhook signature using HMAC SHA-256.
     *
     * @param  string       $payload    Raw request body
     * @param  string|null  $signature  Signature from request header
     * @param  string       $secret     Shared signing secret
     * @return bool                     True if signature is valid
     */
    private function verifySignature(string $payload, ?string $signature, string $secret)
    {
        if (!$signature) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }
}