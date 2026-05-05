<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class NotificationFilter
{
    /**
     * Apply filters to the given HasMany notification query.
     *
     * @param  HasMany  $query    The Eloquent HasMany relationship query instance
     * @param  Request  $request  The incoming HTTP request containing filter parameters
     * @return HasMany            The modified query with applied filters
     */
    public function apply(HasMany $query, Request $request): HasMany
    {
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }

        if ($request->filled('subscriber_id')) {
            $query->where('subscriber_id', $request->subscriber_id);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        return $query;
    }
}