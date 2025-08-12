<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrController extends Controller
{
    public function index()
    {
        return view('qr.form');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:2000',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
        ]);

        // Simpan QR
        $filename = 'qrcodes/qr_' . Str::random(10) . '.png';
        Storage::disk('public')->put(
            $filename,
            QrCode::format('png')
                ->size(800)
                ->errorCorrection('H')
                ->margin(1)
                ->generate($request->input('text'))
        );

        // Simpan logo kalau ada
        $logoUrl = null;
        if ($request->hasFile('logo')) {
            $logoName = 'qrcodes/logo_' . Str::random(10) . '.' . $request->file('logo')->getClientOriginalExtension();
            $request->file('logo')->storeAs('public/qrcodes', basename($logoName));
            $logoUrl = Storage::disk('public')->url($logoName);
        }

        return back()->with([
            'qr_url'   => Storage::disk('public')->url($filename),
            'logo_url' => $logoUrl
        ]);
    }


    private function imageToPngString($image)
    {
        ob_start();
        imagepng($image);
        return ob_get_clean();
    }
}
