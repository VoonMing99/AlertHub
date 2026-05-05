<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriberRequest;
use App\AlertMetrics\EngagementScorer;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class SubscriberController extends Controller
{
    /**
     * Display a paginated list of subscribers with engagement data.
     *
     * @param  int                $id      The project ID
     * @param  EngagementScorer   $scorer  Service for calculating engagement metrics
     * @return LengthAwarePaginator
     */
    public function index(int $id, EngagementScorer $scorer)
    {
        $project = current_org()->projects()->findOrFail($id);
        
        return $project->subscribers()
            ->latest('id')
            ->paginate(5)
            ->through(function ($subscriber) use ($scorer) {
                $score = $scorer->calculateScore($subscriber->id, 'realtime');

                $subscriber->engagement_score = $score;
                $subscriber->engagement_tier = $scorer->getTier($score);

                return $subscriber;
            });;
    }

    /**
     * Store a newly created subscriber for a project.
     *
     * @param  StoreSubscriberRequest  $request
     * @param  int                     $id       The project ID
     * @return JsonResponse
     */
    public function store(StoreSubscriberRequest $request, int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        $subscriber = $project->subscribers()->create(
            $request->validated()
        );

        return response()->json($subscriber, 201);
    }
}
