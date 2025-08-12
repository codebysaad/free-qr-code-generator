@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <h3>QR SVG + Logo (scan-friendly)</h3>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="col-md-6">
            <form action="{{ route('qr.svg.generate') }}" method="post" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Teks / Link</label>
                    <textarea name="text" class="form-control" rows="3" required>{{ old('text') }}</textarea>
                </div>

                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label">Ukuran (px)</label>
                        <input type="number" name="size" class="form-control" value="{{ old('size', 800) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Logo ratio (0.05 - 0.30)</label>
                        <input type="number" step="0.01" name="logo_ratio" class="form-control"
                            value="{{ old('logo_ratio', 0.18) }}">
                        <small class="text-muted">Contoh 0.18 = 18% dari lebar QR</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Logo (opsional)</label>
                        <input type="file" name="logo" class="form-control">
                    </div>
                </div>

                <div class="mt-3">
                    <button class="btn btn-success">Generate</button>
                </div>
            </form>
        </div>
        <div class="col-md-6">
            @if (session('qr_svg_inline'))
                <div class="card">
                    <div class="card-header">
                        <strong>Preview</strong>
                    </div>
                    <div class="card-body text-center">
                        <div
                            style="width: 320px; height: 320px; margin:auto; background:#fff; border:1px solid #eaeaea; padding:8px;">
                            {!! session('qr_svg_inline') !!}
                        </div>
                        <div class="mt-3">
                            <a class="btn btn-primary" href="{{ route('qr.svg.download', session('qr_svg_name')) }}">Download
                                SVG</a>
                            <button id="downloadPngBtn" class="btn btn-secondary">Download PNG</button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Client-side JS: convert inline SVG to PNG and download -->
    <script>
        document.addEventListener('click', function (e) {
            if (e.target && e.target.id === 'downloadPngBtn') {
                e.preventDefault();
                const svgEl = document.querySelector('svg');
                if (!svgEl) return alert('Tidak ada SVG untuk di-download.');

                // Serialize SVG
                const serializer = new XMLSerializer();
                let svgStr = serializer.serializeToString(svgEl);

                // Add name spaces if missing (some browsers)
                if (!svgStr.match(/^<svg[^>]+xmlns="http:\/\/www\.w3\.org\/2000\/svg"/)) {
                    svgStr = svgStr.replace(/^<svg/, '<svg xmlns="http://www.w3.org/2000/svg"');
                }

                // Create image
                const img = new Image();
                const svgBlob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                const url = URL.createObjectURL(svgBlob);

                img.onload = function () {
                    const canvas = document.createElement('canvas');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    const ctx = canvas.getContext('2d');
                    // White background (important)
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0);
                    URL.revokeObjectURL(url);
                    // trigger download
                    const pngUrl = canvas.toDataURL('image/png');
                    const a = document.createElement('a');
                    a.href = pngUrl;
                    a.download = 'qrcode.png';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                };

                img.onerror = function () {
                    alert('Gagal mengkonversi SVG ke PNG (cek console).');
                };

                img.src = url;
            }
        });
    </script>
@endsection