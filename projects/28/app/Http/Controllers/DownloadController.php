<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\LicenseEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    /**
     * Tokenized installer download. The link only works while the license
     * is active and the token has not expired; the file itself is streamed
     * from iMac storage, never served straight from the filesystem.
     */
    public function download(Request $request, string $token): Response|RedirectResponse
    {
        $download = Download::where('token', $token)->first();

        if (! $download) {
            return redirect()->route('licenses.index')
                ->with('error', 'That download link does not exist. Check the link in your license email.');
        }

        $license = $download->license;

        if (! $license->isActive()) {
            return redirect()->route('licenses.index')
                ->with('error', 'License '.$license->license_key.' is '.$license->status.'. Download access has been removed.');
        }

        if ($download->isExpired()) {
            return redirect()->route('licenses.index')
                ->with('error', 'This download link expired on '.$download->expires_at->format('Y-m-d').'. Ask an admin to reissue your license.');
        }

        if (! $download->file_path || ! Storage::disk('local')->exists($download->file_path)) {
            return redirect()->route('licenses.index')
                ->with('error', 'No installer file has been published for '.$license->product->name.' yet. Ask an admin to upload it.');
        }

        LicenseEvent::record($license, 'downloaded', $request->user()->id);

        $filename = basename($download->file_path);

        return response(Storage::disk('local')->get($download->file_path), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
