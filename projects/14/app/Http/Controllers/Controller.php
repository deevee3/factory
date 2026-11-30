<?php

namespace App\Http\Controllers;

use App\Models\Curator;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Curator-only pages (queue and library) resolve the signed-in user's
     * curator row; anyone else gets a plain 403.
     */
    protected function curator(): Curator
    {
        $curator = Auth::user()->curator();

        if (! $curator) {
            abort(403, 'The curator queue and the recommendation library are for the curator only.');
        }

        return $curator;
    }
}
