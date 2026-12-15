<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\DownloadLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves an e-book through a limited download link, and records each download. */
class DownloadController extends Controller
{
    public function __invoke(Request $request, string $token): StreamedResponse
    {
        $link = DB::transaction(function () use ($request, $token) {
            $link = DownloadLink::query()->with('entitlement.product.currentFile')
                ->where('token_hash', DownloadLink::hashToken($token))->lockForUpdate()->first();

            abort_if($link === null || ! $link->isUsable(), 410, 'This download link has expired. Sign in to My account for a new one.');
            abort_if($link->entitlement->product->currentFile === null, 404, 'The file is not available yet. Please contact WellWise.');

            $link->increment('uses');
            $link->downloads()->create([
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);

            return $link;
        });

        $file = $link->entitlement->product->currentFile;
        abort_if($file === null, 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }
}
