<?php

namespace App\Http\Traits\Cetakan;

use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Setting\JenisPerizinan;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\Pemda;
use App\Helpers\MenuHelper;
use Carbon\Carbon;
use MPDF;

trait CetakSuratIzin
{
    public function cetakSurat($permohonanId, $idPerijinan, $idpengesahan, $preview = false)
    {

        $data = Permohonan::with(['jenisperizinan', 'detailobjek', 'pemohon'])->firstWhere('id', $permohonanId);
        $objekIjin = new JenisObjek;
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);

        $detileIjin = [];
        foreach ($data->detailobjek as $i => $v) {
            $objekIjin = $objekIjin->where('id', $v->t_idobjek)->first();

            if ($objekIjin['s_input_type'] !== 'LIST') {
                $detileIjin[$objekIjin['s_field_name']] = $v->t_isiobjek;
            } else {
                $list_data = json_decode($objekIjin['s_list_data']);
                foreach ($list_data as $a) {
                    if ($a->id === $v->t_isiobjek) {
                        $detileIjin[$objekIjin['s_field_name']] = $a->name;
                    }
                }
            }
        }


        $permohonan = $data->toArray();
        $permohonan['pemohon']['t_alamat_pemohon'] = $permohonan['pemohon']['t_jalan_pemohon'] . ' RT. ' . $permohonan['pemohon']['t_rt_pemohon'] . ' RW. ' . $permohonan['pemohon']['t_rw_pemohon'] . ' Desa/Kel. ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ' Kec. ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ' Kab./Kota ' . $permohonan['pemohon']['t_kabupaten_pemohon'] . ' Provinsi ' . $permohonan['pemohon']['t_propinsi_pemohon'];

        $properti = $this->getProperti($idPerijinan, $nopermohonan, $data);

        $filelocation = 'file-surat-permohonan/' . $properti['page_config']['title'] . '.pdf';

        $pdf = MPDF::loadView($properti['template'], [
            'permohonan' => $permohonan,
            'nopermohonan' => $properti['no_register'],
            'qrcode' => $properti['qrcode'],
            'berlaku' => Carbon::now()->addYears(5)->format('d F Y'),
            'detailIjin' => $detileIjin,
            'tanggal' => Carbon::now(),
            'pemda' => Pemda::first(),
            'preview' => $preview
        ], [], $properti['page_config']);

        if ($preview) {
            return $pdf->stream();
        }

        $pdf->getMpdf()->Output(public_path() . '/' . $filelocation, 'F');

        Permohonan::where('id', $permohonanId)->update([
            't_status_permohonan' => 7,
        ]);

        Pengesahan::where('id', $idpengesahan)
            ->update([
                't_lokasi_file' => $filelocation,
            ]);

        return redirect('pengesahan');
    }

    private function getProperti($perizinanId, $nopermohonan, $data_permohonan)
    {
        $jenisPerizinan = JenisPerizinan::where('id', $perizinanId)->first()->toArray();
        $tgl_pengesahan = Carbon::now()->format('d-m-Y');
        $tgl_pengesahan_explod = explode("-", $tgl_pengesahan);
        $bln_romawi = MenuHelper::numberToRomanRepresentation((int) $tgl_pengesahan_explod[1]);
        // dd($bln_romawi);
        switch ($jenisPerizinan['id']) {
            case 1:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'Arial',
                    'format' => [216, 356],
                    'margin_top' => 5,
                    'margin_bottom' => 5,
                ];
                $no_register = 'B/510.42/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.situ';
                break;

            case 2:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 330],
                ];
                $no_register = 'B/551.42/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.izin-gangguan';
                break;
            case 3:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [215, 335],
                ];
                $no_register = 'B/445/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.izin-reklame';
                break;
            case 6:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 297],
                ];
                $no_register = 'B/445/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.iorsu';
                break;
            case 8:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 297],
                ];
                $no_register = 'B/445/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.iorsb';
                break;
            case 10:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 297],
                ];
                $no_register = 'B/445/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.iorsb';
                break;
            case 40:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 330],
                ];
                $no_register = 'B/551.42/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.skab';
                break;
            case 41:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 330],
                ];
                $no_register = 'B/551.42/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.skab';
                break;
            case 42:
                $config = [
                    'title' => $jenisPerizinan['s_namasingkatperizinan'] . '_' . $nopermohonan,
                    'font-family' => 'sans-serif',
                    'format' => [210, 330],
                ];
                $no_register = 'B/551.42/' . $data_permohonan->t_nopermohonan . '/DPMPTSP-P.2/' . $bln_romawi . '/' . $tgl_pengesahan_explod[2];
                $template = 'format-surat.skpskb';
                break;

            default:
                echo 'Maaf, template untuk izin ini belum ada';
                die;
                break;
        }

        return [
            'page_config' => $config,
            'template' => $template,
            'no_register' => $no_register,
            'qrcode' => QrCode::format('svg')->size(120)->generate($no_register)
        ];
    }

    private function cetakIzin($id, $idpengesahan, $preview, $template)
    {
        $data = Permohonan::with(['jenisperizinan', 'detailobjek', 'pemohon'])->firstWhere('id', $id);
        $objekIjin = new JenisObjek;
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);

        // $qrcode = new Qr($nopermohonan);
        $config = [
            'title' => 'SKPSKB_' . $nopermohonan,
            'font-family' => 'serif',
            'format' => [210, 330],
        ];

        $detileIjin = [];
        foreach ($data->detailobjek as $i => $v) {
            $objekIjin = $objekIjin->where('id', $v->t_idobjek)->first();

            if ($objekIjin['s_input_type'] !== 'LIST') {
                $detileIjin[$objekIjin['s_field_name']] = $v->t_isiobjek;
            } else {
                $list_data = json_decode($objekIjin['s_list_data']);
                foreach ($list_data as $a) {
                    if ($a->id === $v->t_isiobjek) {
                        $detileIjin[$objekIjin['s_field_name']] = $a->name;
                    }
                }
            }
        }

        $permohonan = $data->toArray();
        $permohonan['pemohon']['t_alamat_pemohon'] = $permohonan['pemohon']['t_jalan_pemohon'] . ' RT. ' . $permohonan['pemohon']['t_rt_pemohon'] . ' RW. ' . $permohonan['pemohon']['t_rw_pemohon'] . ' Desa/Kel. ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ' Kec. ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ' Kab./Kota ' . $permohonan['pemohon']['t_kabupaten_pemohon'] . ' Provinsi ' . $permohonan['pemohon']['t_propinsi_pemohon'];
        $filelocation = 'file-surat-permohonan/' . $config['title'] . '.pdf';
        $qrcode = QrCode::format('svg')->size(120)->generate('B/510.42/' . $data->t_nopermohonan . '/DPMPTSP-P.2/IX/2021');

        $pdf = MPDF::loadView($template, [
            'permohonan' => $permohonan,
            'nopermohonan' => 'B/510.42/' . $data->t_nopermohonan . '/DPMPTSP-P.2/IX/2021',
            'qrcode' => $qrcode,
            'berlaku' => Carbon::now()->addYears(5)->format('d F Y'),
            'detailIjin' => $detileIjin,
            'tanggal' => Carbon::now(),
            'pemda' => Pemda::first(),
            'preview' => $preview
        ], [], $config);

        if ($preview) {
            return $pdf->stream();
        }

        $pdf->getMpdf()->Output(public_path() . '/' . $filelocation, 'F');

        Permohonan::where('id', $id)->update([
            't_status_permohonan' => 7,
        ]);

        Pengesahan::where('id', $idpengesahan)
            ->update([
                't_lokasi_file' => $filelocation,
            ]);

        return redirect('pengesahan');
    }

    private function cetakSitu($id, $idpengesahan, $preview)
    {
        $data = Permohonan::with(['jenisperizinan', 'detailobjek', 'pemohon'])->firstWhere('id', $id);
        $objekIjin = new JenisObjek;
        // $objekIjin = JenisObjek::where('s_idperizinan', $data->t_idperizinan)->get(['id', 's_field_name', 's_label'])->toArray();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::format('svg')->margin(2)->size(120)->generate($nopermohonan);
        $config = [
            'title' => 'SITU_' . $nopermohonan,
            'font-family' => 'Arial',
            'format' => [216, 356],
            'margin_top' => 5,
            'margin_bottom' => 5,
        ];
        $detileIjin = [];
        foreach ($data->detailobjek as $i => $v) {
            $objekIjin = $objekIjin->where('id', $v->t_idobjek)->first();

            if ($objekIjin['s_input_type'] !== 'LIST') {
                $detileIjin[$objekIjin['s_field_name']] = $v->t_isiobjek;
            } else {
                $list_data = json_decode($objekIjin['s_list_data']);
                foreach ($list_data as $a) {
                    if ($a->id === $v->t_isiobjek) {
                        $detileIjin[$objekIjin['s_field_name']] = $a->name;
                    }
                }
            }
        }

        $permohonan = $data->toArray();
        $permohonan['pemohon']['t_alamat_pemohon'] = $permohonan['pemohon']['t_jalan_pemohon'] . ' RT. ' . $permohonan['pemohon']['t_rt_pemohon'] . ' RW. ' . $permohonan['pemohon']['t_rw_pemohon'] . ' Desa/Kel. ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ' Kec. ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ' Kab./Kota ' . $permohonan['pemohon']['t_kabupaten_pemohon'] . ' Provinsi ' . $permohonan['pemohon']['t_propinsi_pemohon'];
        $filelocation = 'file-surat-permohonan/' . $config['title'] . '.pdf';

        $pdf = MPDF::loadView('format-surat.situ', [
            'permohonan' => $permohonan,
            'nopermohonan' => 'B/510.42/' . $data->t_nopermohonan . '/DPMPTSP-P.2/X/2021',
            'qrcode' => $qrcode,
            'berlaku' => Carbon::now()->addYears(5)->format('d F Y'),
            'detailIjin' => $detileIjin,
            'tanggal' => Carbon::now(),
            'pemda' => Pemda::first()
        ], [], $config);

        if ($preview) {
            return $pdf->stream();
        }

        $pdf->getMpdf()->Output(public_path() . '/' . $filelocation, 'F');

        Permohonan::where('id', $id)->update([
            't_status_permohonan' => 7,
        ]);

        Pengesahan::where('id', $idpengesahan)
            ->update([
                't_lokasi_file' => $filelocation,
            ]);

        // return redirect('pengesahan');
    }
}
