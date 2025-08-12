<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrSvgController extends Controller
{
    public function index()
    {
        return view('qrsvg.form');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:2000',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:2048',
            'size' => 'nullable|integer|min:100|max:2000',
            'logo_ratio' => 'nullable|numeric|min:0.05|max:0.3', // max 30%
        ]);

        $text = $request->input('text');
        $size = (int) $request->input('size', 800);
        // default logo ratio 0.18 (18% of QR width) — aman untuk scanning with error correction H
        $logoRatio = (float) $request->input('logo_ratio', 0.18);

        // generate QR as SVG with high error correction and margin (quiet zone)
        $qrSvg = QrCode::format('svg')
            ->size($size)
            ->errorCorrection('H')  // HIGH (30%)
            ->margin(4)             // quiet zone: 4 modules recommended
            ->generate($text);

        // strip potential XML prolog
        $qrSvg = preg_replace('/^\s*<\?xml.*?\?>\s*/', '', $qrSvg);

        // extract inner content (everything between <svg ...> and </svg>)
        $inner = preg_replace('/^<svg[^>]*>/', '', $qrSvg, 1);
        $inner = preg_replace('/<\/svg>\s*$/', '', $inner, 1);

        // prepare logo data-uri if provided
        $logoDataUri = null;
        if ($request->hasFile('logo')) {
            $logoFile = $request->file('logo');
            $mime = $logoFile->getMimeType();
            $raw = file_get_contents($logoFile->getPathname());
            $b64 = base64_encode($raw);
            $logoDataUri = "data:$mime;base64,$b64";
        }

        // compute logo geometry
        $logoSize = max((int)($size * $logoRatio), 1);
        $logoX = (int)(($size - $logoSize) / 2);
        $logoY = (int)(($size - $logoSize) / 2);

        // background rounded rect behind logo to preserve contrast
        $logoBg = '';
        if ($logoDataUri) {
            $pad = (int) max(1, $logoSize * 0.08); // padding ~8%
            $bgSize = $logoSize + ($pad * 2);
            $bgX = $logoX - $pad;
            $bgY = $logoY - $pad;
            $r = (int) max(2, $bgSize * 0.12); // corner radius
            // white background with slight stroke optional (no stroke to keep simple)
            $logoBg = "<rect x=\"$bgX\" y=\"$bgY\" rx=\"$r\" ry=\"$r\" width=\"$bgSize\" height=\"$bgSize\" fill=\"#ffffff\" />";
        }

        // build final svg
        $finalSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$size" height="$size" viewBox="0 0 $size $size" xmlns:xlink="http://www.w3.org/1999/xlink">
    <g>
        $inner
    </g>
    $logoBg
SVG;

        if ($logoDataUri) {
            // embed logo (SVG <image> supports data uri). preserveAspectRatio slice to fill box if needed.
            $finalSvg .= "\n    <image href=\"$logoDataUri\" x=\"$logoX\" y=\"$logoY\" width=\"$logoSize\" height=\"$logoSize\" preserveAspectRatio=\"xMidYMid meet\" />\n";
        }

        $finalSvg .= "\n</svg>";

        // store svg file
        $filename = 'qrcodes/qr_' . Str::random(10) . '.svg';
        Storage::disk('public')->put($filename, $finalSvg);

        return back()->with([
            'qr_svg_url'  => Storage::disk('public')->url($filename),
            'qr_svg_name' => basename($filename),
            'qr_svg_inline' => $finalSvg,
        ]);
    }

    public function download($filename)
    {
        $path = 'qrcodes/' . $filename;
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
