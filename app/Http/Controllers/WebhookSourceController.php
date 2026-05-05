<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebhookSourceRequest;
use Illuminate\Http\JsonResponse;

class WebhookSourceController extends Controller
{
    /**
     * Store a newly created webhook source for a project.
     *
     * @param  StoreWebhookSourceRequest  $request  The validated request data
     * @param  int                        $id       The project ID
     * @return JsonResponse                        JSON response containing created webhook source
     */
    public function store(StoreWebhookSourceRequest $request, int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        $source = $project->webhookSources()->create(
            $request->validated()
        );

        return response()->json($source, 201);
    }
}
