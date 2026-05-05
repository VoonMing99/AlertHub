<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Filters\NotificationFilter;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationController extends Controller
{
    /**
     * Display a filtered and paginated list of notifications for a project.
     *
     * @param  int                 $id      The project ID
     * @param  Request             $request The incoming HTTP request with filter parameters
     * @param  NotificationFilter  $filter  The filter service for applying query constraints
     * @return LengthAwarePaginator         Paginated list of notifications
     */
    public function index(int $id, Request $request, NotificationFilter $filter)
    {
        $project = current_org()->projects()->findOrFail($id);

        $query = $project->notifications();

        $query = $filter->apply($query, $request);

        return $query->latest('id')->paginate(10);
    }
}
