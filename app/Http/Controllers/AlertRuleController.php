<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlertRuleRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class AlertRuleController extends Controller
{
    /**
     * Display a paginated list of alert rules for a given project.
     *
     * @param  int  $id  The project ID
     * @return LengthAwarePaginator  Paginated list of alert rules
     */
    public function index(int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        return $project->alertRules()->latest('id')->paginate(5);
    }

    /**
     * Store a newly created alert rule for a given project.
     *
     * @param  StoreAlertRuleRequest  $request  The validated request data
     * @param  int                   $id        The project ID
     * @return JsonResponse                     JSON response containing created rule
     */
    public function store(StoreAlertRuleRequest $request, int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        $rule = $project->alertRules()->create(
            $request->validated()
        );

        return response()->json($rule, 201);
    }
}
