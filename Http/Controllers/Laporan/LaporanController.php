<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Setting\Pemda;
use Illuminate\Http\Request;
use MPDF;

class LaporanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('laporan.index');
    }

    public function cetakDaftarIzinTerbit(Request $request)
    {
        $config = [
            'title' => 'DAFTAR IZIN SUDAH',
            'format' => [215, 355],
            'orientation' => 'L'
        ];

        $pdf = MPDF::loadView('laporan.exports.daftar-izin-terbit', [
            'data' => [],
            // 'format' =>
            'pemda' => Pemda::first()
        ], [], $config);

        return $pdf->stream();
    }
}
