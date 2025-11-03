<?php

namespace App\Http\Traits\Cetakan;

use App\Helpers\MenuHelper;
use App\Models\DetailPermohonan\DetailImb;
use App\Models\DetailPermohonan\DetileReklame;
use App\Models\DetailPermohonan\IjinGangguan;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\JenisPerizinan;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Alert;

trait CetakIzin
{
    public function cetakSuratIzin(string $uuid, $preview = false, $pengesahan = null)
    {
        $permohonan = $this->tranformData($uuid);

        $pengsahan = $permohonan['pengesahan'];
        $data = $permohonan['data'];
        $colName = $permohonan['colname'];

        $template = is_null($permohonan['jenisperizinan']['s_file_template']) ?
            public_path('template/' . $permohonan['jenisperizinan']['s_namasingkatperizinan'] . '.docx') :
            public_path('template/' . $permohonan['jenisperizinan']['s_file_template']);

        $listIzinNeedLuas = [1, 2];
        $luas_tmpt_usaha = 0;
        if (isset($data['panjang_tmpt_usaha']) && isset($data['lebar_tmpt_usaha'])) {
            $luas_tmpt_usaha = $data['panjang_tmpt_usaha'] * $data['lebar_tmpt_usaha'];
        }

        $templateProcessor = new TemplateProcessor($template);

        $noijin = $pengsahan->t_nosurat;
        $templateProcessor->setValue('no_izin', $noijin);

        if (!$preview) {
            $t_tglpengesahan = $pengsahan->t_tglpengesahan;
            $bln_tahun_izin = MenuHelper::numberToRomanRepresentation(date('m', strtotime($t_tglpengesahan))) . '/' . date('Y', strtotime($t_tglpengesahan));

            // $stringToQrcode = "No. Izin: " . $noijin . "\r\nNama Pemohon: " . $data['t_nama_pemohon'] . "\r\nMasa Berlaku : " . $data['t_masaberlaku_awal'] . " s/d " . $data['t_masaberlaku_akhir'];
            $stringToQrcode = (string) url($uuid.'/verifikasi-dokumen');

            $qrcode = QrCode::format('png')->size(200)->style('dot')->eye('circle')
                // ->merge('/public/img/default-logo.png', .2)
                ->errorCorrection('H')->generate($stringToQrcode);
            $output_file = '/img/qr-code/' . date('Y_m_d') . '_' . $permohonan['jenisperizinan']['s_namasingkatperizinan'] . '.png';
            Storage::disk('local')->put($output_file, $qrcode);
            $templateProcessor->setImageValue('qrcode', public_path('storage' . $output_file));

            $templateProcessor->setValue('t_tglpengesahan', Carbon::parse($t_tglpengesahan)->isoFormat('D MMMM Y'));
            $templateProcessor->setValue('t_masaberlaku_awal', Carbon::parse($data['t_masaberlaku_awal'])->isoFormat('D MMMM Y'));
            $templateProcessor->setValue('t_masaberlaku_akhir', Carbon::parse($data['t_masaberlaku_akhir'])->isoFormat('D MMMM Y'));
        }

        $nosurat = is_null($pengsahan) ? '   ' : $pengsahan['t_nosurat'];
        $alamat = $data['t_jalan_pemohon'] . ' Rt/Rw ' . $data['t_rt_pemohon'] . '/' . $data['t_rw_pemohon'] . ' Desa/Kel. ' . strtolower($data['t_kelurahan_pemohon']) . ' Kec. ' . strtolower($data['t_kecamatan_pemohon']) .' '. strtolower($data['t_kabupaten_pemohon']) . ' - ' . strtolower($data['t_propinsi_pemohon']);
        $alamat_pic = $data['t_jalan_pic'] . ' Rt/Rw ' . $data['t_rt_pic'] . '/' . $data['t_rw_pic'] . ' Desa/Kel. ' . strtolower($data['t_kelurahan_pic']) . ' Kec. ' . strtolower($data['t_kecamatan_pic']) . ' Kab./Kota ' . strtolower($data['t_kabupaten_pic']) . ' - ' . strtolower($data['t_propinsi_pic']);
        $alamt_usaha = ucwords(strtolower($data['t_jalanobjek'])) . ' Rt/Rw ' . $data['t_rtobjek'] . '/' . $data['t_rwobjek'] . ' Desa/Kel. ' . strtolower($data['t_namakelurahan_objek']) . ' Kec. ' . strtolower($data['t_namakecamatan_objek']);

        $data['t_namakecamatan_objek'] = ucwords(strtolower($data['t_namakecamatan_objek']));
        $data['t_namakelurahan_objek'] = ucwords(strtolower($data['t_namakelurahan_objek']));

        $templateProcessor->setValue('luas_tmpt_usaha', $luas_tmpt_usaha);
        $templateProcessor->setValue('alamat_pemohon', ucfirst($alamat));
        $templateProcessor->setValue('alamat_pic', ucfirst($alamat_pic));
        $templateProcessor->setValue('alamat_objek', ucwords($alamt_usaha, " "));
        $templateProcessor->setValue('status_permohonan', $data['t_jenispermohonan'] == 2 ? 'PERPANJANGAN' : 'BARU');
        $templateProcessor->setValue('pemohon', $data['t_golonganpemohon'] == 2 ? $data['t_nama_pic'] : $data['t_nama_pemohon']);
	
	foreach ($colName as $column) {
            $value = $data[$column] ?? '-';
            $templateProcessor->setValue($column, $this->xmlEscape($value));
        }

        $filename = date('Ymd') . $data['t_nopermohonan'] . '_' . $permohonan['jenisperizinan']['s_namasingkatperizinan'];

        $url_file = public_path() . '/surat-izin/word/' . $filename . '.docx';
        // $url_file_pdf = $preview ? '/surat-izin/preview/' : '/surat-izin/terbit/';
        $url_file_pdf = '/surat-izin/preview/';

        try {
            $templateProcessor->saveAs($url_file);
        } catch (\Throwable $th) {
            report($th);
	    dd($e->getMessage(), $e->getTraceAsString());
        }

        if (!File::exists($url_file)) {
            return false;
        }

        // $command = 'libreoffice --headless --convert-to pdf ' . $url_file . ' --outdir ' . public_path() . $url_file_pdf;
        $command = 'export HOME=/tmp && libreoffice7.2 --headless --convert-to pdf ' . $url_file . ' --outdir ' . public_path() . $url_file_pdf;

        exec($command, $val, $err);

        Log::info($err);
        Log::info($val);

        $file = public_path() . $url_file_pdf . $filename . '.pdf';
        $headers = array('Content-Type: application/pdf');

        if ($preview) {
            $file = $url_file_pdf . $filename . '.pdf';
            return $file;
        }

        $pengsahan->update([
            't_lokasi_file' => '/surat-izin/terbit/' . $filename . '_signed.pdf'
        ]);

        return [
            'lokasi_file' => $url_file_pdf,
            'nama_file' => $filename . '.pdf',
        ];
    }

    private function tranformData($uuid)
    {
        setlocale(LC_TIME, 'id_ID');
        $permohonan = Permohonan::with([
            'pemohon',
            'jenisperizinan',
            'detailobjek',
            'pengesahan',
            'rekomendasiKecamtan',
            'verifikasiTeknis',
            'detailImb'
        ])
            ->where('uuid', $uuid)->first();

        $pengsahan = Pengesahan::where('t_idpermohonan', $permohonan->id)->first();
        $objekIjin = new JenisObjek();
        $jenisPerizinan = new JenisPerizinan();
        $dataPermohonan = $permohonan->getAttributes();

        $listDateVariable = ["t_tglpermohonan", "created_at", "updated_at", "t_masaberlaku_awal", "t_masaberlaku_akhir", "t_tglrekomendasi", "t_tglsk"];
        $data = [];
        foreach ($dataPermohonan as $key => $value) {
            if (is_null($value)) {
                $data[$key] = '';
            } else {
                $data[$key] = in_array($key, $listDateVariable) ?
                    date('d-m-Y', strtotime($value)) :
                    $value;
            }
        }

        $perizinan = $jenisPerizinan->with(['objekPerizinan'])->firstWhere('id', $permohonan->t_idperizinan);
        $objekFilled = $permohonan->detailobjek->toArray();

        $pemohon = $permohonan->pemohon->getOriginal();
        $colName = array_keys($permohonan->getAttributes());
        $colPemohon = array_keys($permohonan->pemohon->getOriginal());


        foreach ($colPemohon as $val) {
            array_push($colName, $val);

            $data[$val] = in_array($val, $listDateVariable) ?
                date('d-m-Y', strtotime($pemohon[$val])) :
                $pemohon[$val];
        }

        if ($permohonan->jenisperizinan->s_rekomendasi_kecamatan && $permohonan->t_jenispermohonan != 2) {
            $rekomendasiKecamtan = $permohonan->rekomendasiKecamtan->getOriginal();
            $colrekomendasiKecamtan = array_keys($permohonan->rekomendasiKecamtan->getOriginal());
            foreach ($colrekomendasiKecamtan as $val) {
                $valColname = $val;

                if ($val == 't_tglrekomendasi') {
                    $valColname = 'tgl_rekomendasi_kecamatan';
                }

                if ($val == 't_norekomendasi') {
                    $valColname = 'no_rekomendasi_kecamatan';
                }
                array_push($colName, $valColname);

                $data[$valColname] = in_array($val, $listDateVariable) ?
                    Carbon::parse($rekomendasiKecamtan[$val])->isoFormat('D MMMM Y') :
                    $rekomendasiKecamtan[$val];
            }
        } else {
            array_push($colName, 'tgl_rekomendasi_kecamatan');
            array_push($colName, 'no_rekomendasi_kecamatan');
            $data['tgl_rekomendasi_kecamatan'] = "-";
            $data['no_rekomendasi_kecamatan'] = "-";
        }

        if ($permohonan->jenisperizinan->s_rekomendasi == 1) {
            $rekomendaisTeknis = $permohonan->verifikasiTeknis->getOriginal();
            $colRekommendasiTeknis = array_keys($permohonan->verifikasiTeknis->getOriginal());
            foreach ($colRekommendasiTeknis as $val) {
                $valColname = $val;

                if ($val == 't_tglsk') {
                    $valColname = 'tgl_rekomendasi_dinas';
                }

                if ($val == 't_nomorsk') {
                    $valColname = 'no_rekomendasi_dinas';
                }
                array_push($colName, $valColname);

                $data[$valColname] = in_array($val, $listDateVariable) ?
                    Carbon::parse($rekomendaisTeknis[$val])->isoFormat('D MMMM Y') :
                    $rekomendaisTeknis[$val];
            }
        }

        $detileIjin = [];
        foreach ($perizinan->objekPerizinan as $key => $objek) {
            array_push($colName, $objek["s_field_name"]);
            $result_data = $this->search($permohonan->detailobjek->toArray(), $objek->id);

            if (count($result_data) > 0) {
                if ($objek['s_input_type'] !== 'LIST') {
                    $data[$objek['s_field_name']] = $objek['s_data_input_type'] == "D" ?
                        date('d-m-Y', strtotime($result_data['t_isiobjek'])) :
                        $result_data['t_isiobjek'];
                } else {
                    $list_data = json_decode($objek['s_list_data']);
                    foreach ($list_data as $a) {
                        if ($a->id === $result_data['t_isiobjek']) {
                            $data[$objek['s_field_name']] = $a->name;
                        }
                    }
                }
            } else {
                $data[$objek['s_field_name']] = "-";
            }
        }

        if ($permohonan->jenisperizinan['s_namasingkatperizinan'] == "HO") {
            $ijinGangguan = IjinGangguan::where('t_permohonan_id', $permohonan->id)->first();
            $colNameIjinGangguan = array_keys($ijinGangguan->getAttributes());

            foreach ($colNameIjinGangguan as $val) {
                array_push($colName, $val);

                $data[$val] = $ijinGangguan[$val];
            }
        }

        if (in_array($permohonan->jenisperizinan['s_namasingkatperizinan'], ["IMB", "IMB-MT"])) {
            array_push($colName, 'fungsi_bangunan');
            array_push($colName, 'tingkat_bangunan');
            array_push($colName, 'jenis_bangunan');
            array_push($colName, 'luas_bng_imb');

            $data['fungsi_bangunan'] = $permohonan->detailImb->gunaBanguna->guna_bangunan;
            $data['tingkat_bangunan'] = $permohonan->detailImb->tingkatBangunan->keterangan;
            $data['jenis_bangunan'] = $permohonan->detailImb->tarifBangunan->keterangan;
            $data['luas_bng_imb'] = $permohonan->detailImb->luas_bng_imb;

            $detailImb = DetailImb::where('t_permohonan_id', $permohonan->id)->first();
            $colNameImb = array_keys($detailImb->getAttributes());

            foreach ($colNameImb as $val) {
                array_push($colName, $val);

                $data[$val] = $detailImb[$val];
            }
        }

        if ($permohonan->jenisperizinan['s_namasingkatperizinan'] == "IR") {
            $detailReklame = DetileReklame::where('t_permohonan_id', $permohonan->id)->first()->toArray();

            foreach ($detailReklame as $key => $value) {
                array_push($colName, $key);
                $data[$key] = $value;
            }
        }

        $colName = array_unique($colName);
        return [
            'data' => $data,
            'colname' => $colName,
            'jenisperizinan' => $permohonan->jenisperizinan,
            'pengesahan' => $pengsahan
        ];
    }

    function search(array $array, $key)
    {
        $results = array();
        if (is_array($array)) {
            foreach ($array as $subarray) {
                if ($subarray['t_idobjek'] == $key) {
                    $results = $subarray;
                }
            }
        }

        return $results;
    }

    function xmlEscape($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
