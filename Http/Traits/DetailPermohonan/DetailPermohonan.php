<?php

namespace App\Http\Traits\DetailPermohonan;

use App\Models\DetailImb\GunaBangunan;
use App\Models\DetailImb\KelasLuasBangunan;
use App\Models\DetailImb\PapanNamaBangunan;
use App\Models\DetailImb\PembatasBangunan;
use App\Models\DetailImb\PenandaMasukBangunan;
use App\Models\DetailImb\TarifBangunan;
use App\Models\DetailImb\TingkatBangunan;
use App\Models\DetailPermohonan\DetailImb;
use App\Models\DetailPermohonan\IjinGangguan;

trait DetailPermohonan
{
    public function detailIzinGangguan($post, $idPermohonan)
    {
        $ijinGangguna = new IjinGangguan;
        $getDatalama = $ijinGangguna::where('t_permohonan_id', $idPermohonan)->first();
        $t_luas_usaha = $post['panjang_tmpt_usaha'] * $post['lebar_tmpt_usaha'];

        $data = [

            't_index_lokasi' => $post['t_index_lokasi'],
            't_tarif_dasar' => $post['t_tarif_dasar'],
            't_index_gangguan' => $post['t_index_gangguan'],
            't_panjang' => $post['panjang_tmpt_usaha'],
            't_lebar' => $post['lebar_tmpt_usaha'],
            't_luas_usaha' => $t_luas_usaha,
        ];

        if ($getDatalama) {
            return IjinGangguan::where('id', $getDatalama->id)->update($data);
        } else {
            $data['t_permohonan_id'] = $idPermohonan;
            return IjinGangguan::create($data);
        }
    }

    public function detailImb($post, $idPermohonan, $imbmt = false)
    {
        $detailIMB = new DetailImb;
        $getDatalama = $detailIMB::where('t_permohonan_id', $idPermohonan)->first();

        $tingkat_bangunan = TingkatBangunan::where('tingkat_bng', '=', $post['tingkat_bangunan'])->first();
        $koefisien_tingkat = $tingkat_bangunan ?? TingkatBangunan::where('tingkat_bng', 6)->first();
        // dd($getDatalama);

        $koefisien_guna = GunaBangunan::where('id', $post['guna_bangunan_id'])->first()->toArray();
        $tarif_bangunan = TarifBangunan::where('id', $post['tarif_bangunan_id'])->first()->toArray();

        $tarif_pembatas = is_null($post['pembatas_bangunan_id']) ? [null] : PembatasBangunan::where('id', $post['pembatas_bangunan_id'])->pluck('tarif')->toArray();
        $tarif_penanda_masuk = is_null($post['penanda_masuk_id']) ? [null] : PenandaMasukBangunan::where('id', $post['penanda_masuk_id'])->pluck('tarif')->toArray();
        $tarif_papan_nama = is_null($post['papan_nama_id']) ? [null] : PapanNamaBangunan::where('id', $post['papan_nama_id'])->pluck('tarif')->toArray();

        $luas_tanah = $post['panjang_tanah_imb'] * $post['lebar_tanah_imb'];
        $luas_bangunan = $imbmt ?
            $post['panjang_bangunan_imb'] * $post['lebar_bangunan_imb'] :
            $post['panjang_bangunan_imb'] * $post['lebar_bangunan_imb'] * $post['tingkat_bangunan'];
        $koefisienLuasBng = KelasLuasBangunan::where('min_luas', '<=', $luas_bangunan)->where('max_luas', '>=', $luas_bangunan)->first()->toArray();

        $total_retribusi = $tarif_bangunan['tarif'] * $koefisienLuasBng['koefisien'] * $koefisien_tingkat['koefisien'] * $koefisien_guna['koefisien'];

        if (!is_null($tarif_pembatas[0])) {
            $total_retribusi = $total_retribusi + $tarif_pembatas[0];
        }
        if (!is_null($tarif_penanda_masuk[0])) {
            $total_retribusi = $total_retribusi + $tarif_penanda_masuk[0];
        }
        if (!is_null($tarif_papan_nama[0])) {
            $total_retribusi = $total_retribusi + $tarif_papan_nama[0];
        }


        $data = [
            't_permohonan_id' =>  $idPermohonan,
            'panjang_tanah_imb' =>  $post['panjang_tanah_imb'],
            'lebar_tanah_imb' =>  $post['lebar_tanah_imb'],
            'luas_tanah_imb' =>  $luas_tanah,
            'panjang_bng_imb' =>  $post['panjang_bangunan_imb'],
            'lebar_bng_imb' =>  $post['lebar_bangunan_imb'],
            'luas_bng_imb' =>  $luas_bangunan,
            'jenis_pembangunanid' =>  $post['jenis_pembangunanid'],
            'tarif_bangunan_id' =>  $post['tarif_bangunan_id'],
            'tarif_bangunan' =>  $tarif_bangunan['tarif'],
            'luas_bangunan_id' =>  $koefisienLuasBng['id'],
            'koefisien_luas' =>  $koefisienLuasBng['koefisien'],
            'tingkat_bangunan_id' =>  $koefisien_tingkat['id'],
            'tingkat_bangunan' => $post['tingkat_bangunan'],
            'koefisien_tingkat' =>  $koefisien_tingkat['koefisien'],
            'guna_bangunan_id' =>  $post['guna_bangunan_id'],
            'koefisien_guna' =>  $koefisien_guna['koefisien'],
            'pembatas_bangunan_id' =>  $post['pembatas_bangunan_id'],
            'luas_pembatas_imb' =>  $post['luas_pembatas_imb'],
            'tarif_pembatas' =>  $tarif_pembatas[0],
            'penanda_bangunan_id' =>  $post['penanda_masuk_id'],
            'luas_penanda_masuk_imb' =>  $post['luas_penanda_masuk_imb'],
            'tarif_penanda' =>  $tarif_penanda_masuk[0],
            'papan_nama_id' =>  $post['papan_nama_id'],
            'luas_papan_nama_imb' =>  $post['luas_papan_nama_imb'],
            'tarif_papan_nama' =>  $tarif_papan_nama[0],
            'total_retribusi' =>  $total_retribusi,
        ];

        if (!is_null($getDatalama)) {
            return $detailIMB->where('id', $getDatalama->id)->update($data);
        } else {
            $data['t_permohonan_id'] = $idPermohonan;
            return $detailIMB->create($data);
        }
    }
}
