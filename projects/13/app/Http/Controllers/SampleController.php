<?php

namespace App\Http\Controllers;

use App\Models\AuditSample;
use App\Services\AuditScoring;
use Illuminate\View\View;

class SampleController extends Controller
{
    /**
     * The public sample audit: the PRD's seed week, scored by the same rules
     * the app applies to a real audit.
     */
    public function show(): View
    {
        $samples = AuditSample::ordered();

        return view('sample', [
            'samples' => $samples,
            'score' => AuditScoring::fakeWorkScore($samples),
            'patterns' => AuditScoring::topPatterns($samples),
        ]);
    }
}
