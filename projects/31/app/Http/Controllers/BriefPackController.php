<?php

namespace App\Http\Controllers;

use App\Models\Brief;
use App\Models\BriefPack;
use App\Models\Export;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Brief packs (PRD pages "Brief packs" and "Export preview").
 *
 * Packs are listed, opened, exported as CSV/JSON (a real file written to
 * storage/app/public/exports and a row recorded in app_31_exports), archived,
 * or deleted along with their briefs.
 */
class BriefPackController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('packs', [
            'user' => $user,
            'packs' => BriefPack::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function show(BriefPack $pack): View
    {
        $this->authorizePack($pack);

        return view('pack', [
            'user' => Auth::user(),
            'pack' => $pack,
            'briefs' => $pack->briefs,
            'exports' => $pack->exports,
        ]);
    }

    public function exportPreview(Request $request, BriefPack $pack): View
    {
        $this->authorizePack($pack);

        $format = $request->query('format', Auth::user()->export_format ?? 'csv');
        $format = in_array($format, ['csv', 'json'], true) ? $format : 'csv';

        return view('export', [
            'user' => Auth::user(),
            'pack' => $pack,
            'briefs' => $pack->briefs,
            'format' => $format,
            'preview' => $format === 'csv' ? $this->toCsv($pack) : $this->toJson($pack),
        ]);
    }

    public function download(Request $request, BriefPack $pack): Response
    {
        $this->authorizePack($pack);

        $validated = $request->validate([
            'format' => ['required', 'in:csv,json'],
        ]);

        $format = $validated['format'];
        $fileName = 'adloop-pack-'.$pack->id.'-'.$format.'.'.($format === 'csv' ? 'csv' : 'json');
        $content = $format === 'csv' ? $this->toCsv($pack) : $this->toJson($pack);

        Storage::disk('public')->put('exports/'.$fileName, $content);

        Export::create([
            'pack_id' => $pack->id,
            'user_id' => Auth::user()->id,
            'format' => $format,
            'file_name' => $fileName,
        ]);

        $pack->update(['status' => 'exported']);

        return response($content, 200, [
            'Content-Type' => $format === 'csv' ? 'text/csv' : 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function archive(BriefPack $pack): RedirectResponse
    {
        $this->authorizePack($pack);

        $pack->update(['status' => 'archived']);

        return redirect()->route('packs.show', $pack)
            ->with('status', 'Pack archived. Saved briefs stay viewable and exportable.');
    }

    public function destroy(BriefPack $pack): RedirectResponse
    {
        $this->authorizePack($pack);

        Brief::where('pack_id', $pack->id)->delete();
        Export::where('pack_id', $pack->id)->delete();
        $pack->delete();

        return redirect()->route('packs.index')->with('status', 'Pack and its briefs deleted.');
    }

    private function authorizePack(BriefPack $pack): void
    {
        if ($pack->user_id !== Auth::user()->id) {
            abort(403, 'That pack belongs to another account.');
        }
    }

    private function toCsv(BriefPack $pack): string
    {
        $lines = ['variation_number,hook,body,cta,format,preview_label'];

        foreach ($pack->briefs as $brief) {
            $lines[] = implode(',', [
                $brief->variation_number,
                '"'.str_replace('"', '""', $brief->hook).'"',
                '"'.str_replace('"', '""', $brief->body).'"',
                '"'.str_replace('"', '""', (string) $brief->cta).'"',
                '"'.str_replace('"', '""', (string) $brief->format).'"',
                '"'.str_replace('"', '""', (string) $brief->preview_label).'"',
            ]);
        }

        return implode("\n", $lines)."\n";
    }

    private function toJson(BriefPack $pack): string
    {
        return json_encode([
            'pack' => [
                'id' => $pack->id,
                'week_start' => $pack->week_start->toDateString(),
                'target_count' => $pack->target_count,
                'status' => $pack->status,
                'product' => $pack->product?->name,
                'winner' => $pack->winner?->winner_id,
                'render_path' => 'Hand-run / Motion Bot / vidbot — M4 Phase 1 not verified live',
            ],
            'briefs' => $pack->briefs->map(fn (Brief $brief) => [
                'variation_number' => $brief->variation_number,
                'hook' => $brief->hook,
                'body' => $brief->body,
                'cta' => $brief->cta,
                'format' => $brief->format,
                'preview_label' => $brief->preview_label,
            ])->all(),
        ], JSON_PRETTY_PRINT);
    }
}
