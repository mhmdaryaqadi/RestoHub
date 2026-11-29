<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableQrController extends Controller
{
    /**
     * Menampilkan stiker QR Code meja siap cetak.
     * URL tujuan otomatis mengikuti host yang sedang diakses (termasuk VS Code Ports HTTPS).
     */
    public function show(Request $request, Table $table): View
    {
        $orderUrl = $request->getSchemeAndHttpHost() . '/order?token=' . $table->qr_token;

        $renderer = new ImageRenderer(
            new RendererStyle(260, 2),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($orderUrl);

        return view('admin.tables.qr-print', compact('table', 'orderUrl', 'qrSvg'));
    }
}
