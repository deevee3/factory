<?php

namespace App\Http\Controllers;

use App\Models\BriefPack;
use App\Models\CaseStudy;
use App\Models\Export;
use App\Models\RenderPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Case study pack (PRD page "Case study pack").
 *
 * Packages a brief pack for a pilot case study and labels the render path
 * honestly: M4 is not live, so the pilot runs hand-run / Motion Bot / vidbot
 * until M4 Phase 1 is verified.
 */
class CaseStudyController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('case_studies', [
            'user' => $user,
            'caseStudies' => CaseStudy::orderBy('created_at', 'desc')->get(),
            'packs' => BriefPack::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
            'renderPaths' => RenderPath::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pack_id' => ['required', 'integer'],
            'brand_name' => ['required', 'string', 'max:255'],
            'render_path' => ['required', 'string', 'max:255'],
            'pilot_status' => ['required', 'in:pilot,paid,signed'],
        ]);

        $pack = BriefPack::where('user_id', Auth::user()->id)->find($validated['pack_id']);

        if ($pack === null) {
            return redirect()->route('case-studies')
                ->with('error', 'Pick one of your own brief packs to package as a case study.');
        }

        $study = CaseStudy::create([
            'pack_id' => $pack->id,
            'brand_name' => $validated['brand_name'],
            'render_path' => $validated['render_path'],
            'pilot_status' => $validated['pilot_status'],
        ]);

        return redirect()->route('case-studies')
            ->with('status', 'Case study saved for '.$study->brand_name.' (render path: '.$study->render_path.').');
    }

    public function export(CaseStudy $study): Response
    {
        $pack = $study->pack;

        if ($pack === null) {
            abort(404, 'That case study has no brief pack attached.');
        }

        $fileName = 'adloop-case-study-'.$study->id.'.json';

        $content = json_encode([
            'brand' => $study->brand_name,
            'pilot_status' => $study->pilot_status,
            'render_path' => $study->render_path,
            'render_path_note' => 'M4 Phase 1 is not verified live; no variation here is an M4 render.',
            'pack' => [
                'id' => $pack->id,
                'week_start' => $pack->week_start->toDateString(),
                'target_count' => $pack->target_count,
                'status' => $pack->status,
                'product' => $pack->product?->name,
                'winner' => $pack->winner?->winner_id,
            ],
            'briefs' => $pack->briefs->map(fn ($brief) => [
                'variation_number' => $brief->variation_number,
                'hook' => $brief->hook,
                'body' => $brief->body,
                'cta' => $brief->cta,
                'format' => $brief->format,
                'preview_label' => $brief->preview_label,
            ])->all(),
        ], JSON_PRETTY_PRINT);

        Storage::disk('public')->put('case-studies/'.$fileName, $content);

        Export::create([
            'pack_id' => $pack->id,
            'user_id' => Auth::user()->id,
            'format' => 'json',
            'file_name' => $fileName,
        ]);

        return response($content, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }
}
