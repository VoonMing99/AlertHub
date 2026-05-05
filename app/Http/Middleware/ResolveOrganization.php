<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Organization;

class ResolveOrganization
{
    /**
     * Handle an incoming request.
     *
     * @param  Request                             $request  The incoming HTTP request
     * @param  Closure(Request): Response          $next     The next middleware in the pipeline
     * @return Response                                       The HTTP response
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Missing API token',
                'error' => 'NO_TOKEN',
            ], 401);
        }

        $org = Organization::where('api_token', $token)->first();

        if (!$org) {
            return response()->json([
                'message' => 'Invalid API token',
                'error' => 'INVALID_TOKEN',
            ], 401);
        }

        app()->instance('currentOrg', $org);

        return $next($request);
    }
}
