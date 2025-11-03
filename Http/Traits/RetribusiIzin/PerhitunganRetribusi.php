<?php

namespace App\Http\Traits\RetribusiIzin;

use App\Models\DetailPermohonan\DetailImb;
use App\Models\DetailPermohonan\DetileReklame;
use App\Models\DetailPermohonan\IjinGangguan;
use App\Models\Permohonan\Permohonan;
use Illuminate\Http\Request;
use Svg\Tag\Rect;

trait PerhitunganRetribusi
{
    public function hitungReklame(Request $request)
    {
        $validated = $request->validate([
            't_jenis_reklame' => 'required',
            't_jenis_jalan' => 'required',
            't_jmlh_muka' => 'required',
            't_panjang_reklame' => 'required',
            't_lebar_reklame' => 'required'
        ]);
        $njopr = config('constants.reklame.njopr');
        $nspr = config('constants.reklame.nspr');

        $response = [
            'njopr' => $njopr[$validated['t_jenis_reklame']],
            'nspr' => $nspr[$validated['t_jenis_reklame']][$validated['t_jenis_jalan']],
        ];
        $response['nsr'] = $response['njopr'] + $response['nspr'];
        $response['t_jmlh_retribusi'] = $validated['t_panjang_reklame'] * $validated['t_lebar_reklame'] * $validated['t_jmlh_muka'] * $response['nsr'];

        return response()->json($response, 201);
    }

    public function simpanRetribusiReklame($data)
    {
        return DetileReklame::create($data);
    }

    public function hitungHO(Request $request)
    {
        $detileIjinGangguan = IjinGangguan::where('t_permohonan_id', $request->permohonanId)->first();
dd($detileIjinGangguan);
        $index = $detileIjinGangguan->t_tarif_dasar * $detileIjinGangguan->t_index_lokasi / $detileIjinGangguan->t_index_gangguan;
        $jmlhRetribusi = $index * (int) $detileIjinGangguan->t_luas_usaha;

        $response = [
            't_luas_usaha' => $detileIjinGangguan->t_luas_usaha,
            'jmlh_retribusi' => round($jmlhRetribusi),
            't_index_lokasi' => $detileIjinGangguan['t_index_lokasi'],
            't_tarif_dasar' => $detileIjinGangguan['t_tarif_dasar'],
            't_index_gangguan' => $detileIjinGangguan['t_index_gangguan'],
        ];


        return response()->json($response, 200);
    }

    public function hitungIMB(Request $request)
    {
        $detailImb = DetailImb::where('t_permohonan_id', $request->permohonanId)->first();

        $luas_tanah = '<span style="font-weight: 600">' . $detailImb->panjang_tanah_imb . ' m x ' . $detailImb->lebar_tanah_imb . ' m = ' . $detailImb->luas_tanah_imb . ' m<sup>2</sup></span>';
        $luas_bangunan = '<span  style="font-weight: 600">' . $detailImb->panjang_bng_imb . ' m x ' . $detailImb->lebar_bng_imb . 'm x ' . $detailImb->tingkat_bangunan . ' tingkat = ' . $detailImb->luas_bng_imb . ' m<sup>2</sup></span>';

        $response = [
            'luas_tanah' => $luas_tanah,
            'luas_bangunan' => $luas_bangunan,
            'jenis_pembangunan' => $detailImb->jenisPembangunan->keterangan,
            'tarif_dasar' => $detailImb->tarifBangunan->tarif,
            'tarif_keterangan' => $detailImb->tarifBangunan->keterangan,
            'koefisien_luas' => $detailImb->koefisien_luas,
            'keterangan_luas' => '<span>Bangunan dari ' . $detailImb->kelasLuasBangunan->min_luas . ' m<sup>2</sup> s/d ' . $detailImb->kelasLuasBangunan->max_luas . ' m<sup>2</sup></span>',
            'kokefisiesnsi_tingkat' => $detailImb->koefisien_tingkat,
            'keterangan_tingkat' => $detailImb->tingkatBangunan->keterangan,
            'koefisiensi_guna_banguna' => $detailImb->koefisien_guna,
            'keterangan_guna_banguna' => $detailImb->gunaBanguna->guna_bangunan,
            'keterangan_pembatas' => is_null($detailImb->pembatas_bangunan_id) ? null : $detailImb->pembatasBangunan->keterangan,
            'tarif_pembatas' => is_null($detailImb->pembatas_bangunan_id) ? null : $detailImb->pembatasBangunan->tarif,
            'luas_pembatas' => is_null($detailImb->pembatas_bangunan_id) ? null : $detailImb->luas_pembatas_imb,
            'keterangan_penadamasuk' => is_null($detailImb->penanda_bangunan_id) ? null : $detailImb->penandaMasukBangunan->keterangan,
            'tarif_penadamasuk' => is_null($detailImb->penanda_bangunan_id) ? null : $detailImb->penandaMasukBangunan->tarif,
            'luas_penadamasuk' => is_null($detailImb->penanda_bangunan_id) ? null : $detailImb->luas_penanda_masuk_imb,
            'keterangan_papannama' => is_null($detailImb->papan_nama_id) ? null : $detailImb->pembatasBangunan->keterangan,
            'tarif_papannama' => is_null($detailImb->papan_nama_id) ? null : $detailImb->pembatasBangunan->tarif,
            'luas_papannama' => is_null($detailImb->papan_nama_id) ? null : $detailImb->luas_penanda_masuk_imb,
            'koefisiensi_perhitungan' => $detailImb->total_retribusi
        ];

        return response()->json($response, 200);
    }

    public function hitungTreibusi(Request $request)
    {
        $permohonan = Permohonan::select('t_jmlh_retribusi')->where('id', $request->permohonanId)->first();

        return response()->json($permohonan->toArray(), 200);
    }
}
