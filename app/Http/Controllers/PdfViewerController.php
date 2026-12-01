<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Shows stored PDFs with PDF.js instead of the browser's PDF viewer, which
 * browser extensions (e.g. Adobe Acrobat) can take over and break.
 *
 * The browser cannot read the storage buckets directly (CORS), so file()
 * passes the bytes through this app. It only fetches addresses listed in
 * config/pdf_viewer.php, and a private file still needs its signed URL.
 */
class PdfViewerController extends Controller
{
    public function show(Request $request)
    {
        $src = $this->allowedSource($request);

        return view('pages.pdf-viewer', [
            'src'      => $src,
            'fileName' => basename(rawurldecode((string) parse_url($src, PHP_URL_PATH))),
        ]);
    }

    public function file(Request $request)
    {
        $src = $this->allowedSource($request);

        try {
            $upstream = Http::withOptions(['stream' => true, 'allow_redirects' => false])
                ->timeout(120)
                ->get($src);
        } catch (\Throwable $e) {
            // Log the path only: the query string holds the signature.
            Log::warning('PDF viewer fetch failed', ['path' => parse_url($src, PHP_URL_PATH), 'error' => $e->getMessage()]);
            abort(502);
        }

        // Storage answers 400 / 403 once a signed URL has expired.
        abort_if(in_array($upstream->status(), [400, 403], true), 410);
        abort_if($upstream->status() === 404, 404);
        abort_unless($upstream->status() === 200, 502);

        $body = $upstream->toPsrResponse()->getBody();

        // Deliberately not application/pdf, so extensions and download
        // managers leave this request alone.
        $headers = [
            'Content-Type'           => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ];
        if ($length = $upstream->header('Content-Length')) {
            $headers['Content-Length'] = $length;
        }

        return response()->stream(function () use ($body) {
            while (!$body->eof()) {
                echo $body->read(65536);
                flush();
            }
        }, 200, $headers);
    }

    /** The ?src= address, only if it is a PDF in one of the allowed storage locations. */
    private function allowedSource(Request $request): string
    {
        $src  = (string) $request->query('src', '');
        $path = rawurldecode((string) parse_url($src, PHP_URL_PATH));

        $allowed = Str::startsWith($src, config('pdf_viewer.sources', []))
            && Str::endsWith(Str::lower($path), '.pdf')
            && !preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $path);

        abort_unless($allowed, 403, 'This file cannot be opened in the PDF viewer.');

        return $src;
    }
}
