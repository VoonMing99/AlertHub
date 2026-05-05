<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Http\Requests\StoreProjectRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class ProjectController extends Controller
{
    /**
     * Display a paginated list of projects for the current organization.
     *
     * @return LengthAwarePaginator
     */
    public function index()
    {
        return current_org()->projects()->latest('id')->paginate(5);
    }

    /**
     * Store a newly created project for the current organization.
     *
     * @param  StoreProjectRequest  $request
     * @return JsonResponse
     */
    public function store(StoreProjectRequest $request)
    {
        $project = Project::create([
            'organization_id' => current_org()->id,
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json($project, 201);
    }

    /**
     * Display a specific project, optionally loading allowed relationships.
     *
     * Supported query parameter:
     * - includes: comma-separated list of allowed relations to load
     *
     * @param  int  $id  The project ID
     * @return JsonResponse
     */
    public function show(int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        $includes = request()->query('includes');

        if ($includes) {
            $includes = explode(',', $includes);

            $allowed = $project->allowedIncludes();

            $relations = array_values(array_intersect($includes, $allowed));

            $project->load($relations);
        }

        return response()->json($project);
    }

    /**
     * Update an existing project within the current organization.
     *
     * @param  StoreProjectRequest  $request
     * @param  int                  $id       The project ID
     * @return JsonResponse
     */
    public function update(StoreProjectRequest $request, int $id)
    {
        $project = current_org()->projects()->findOrFail($id);

        $project->update($request->validated());

        return response()->json($project);
    }
}
