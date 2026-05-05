<?php

use App\Models\Organization;

/**
 * Get the currently resolved organization.
 *
 * This helper retrieves the organization instance that was
 * bound into the service container (e.g. by middleware).
 *
 * @return Organization
 */
function current_org(): Organization
{
    return app('currentOrg');
}