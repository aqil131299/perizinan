<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Pembayaran\Pembayaran;
use App\Models\Permohonan\Permohonan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Ramsey\Uuid\Uuid;

use function React\Promise\Stream\first;

class RetribusiController extends Controller
{
    public function inquiry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'billing_id' => 'required|digits:12'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => $validator->errors(),
                'success' => false,
                'code' => 422,
                'mode' => 'INQ',
                'message' => 'Request tidak dapat diprosess'
            ], 200);
        }

        $permohonan = new Permohonan;
        $permohonan = $permohonan->with(['pemohon', 'validasi', 'jenisperizinan', 'pembayaran'])
            // ->doesntHave('pembayaran')
            ->where('t_kodebilling', $request->billing_id)->first();

        if (!$permohonan) {
            return response()->json([
                'data' => [
                    'billing_id' => '',
                    'nama_wr' => '',
                    'alamat_wr' => '',
                    'tahun_retribusi' => '',
                    'bulan_retribusi' => '',
                    'tagihan_pokok' => 0,
                    'jenis_izin' => '',
                    'tanggal_jatuh_tempo' => '',
                    'denda' => 0,
                ],
                'success' => false,
                'code' => 404,
                'mode' => 'INQ',
                'message' => 'Data tidak ditemukan'
            ], 200);
        }

        $permohonan = $permohonan->toArray();
        $cekDenda = $this->cekDenda(
            $permohonan['validasi']['t_tgljatuhtempo'],
            Carbon::now()->format('Y-m-d'),
            $permohonan['t_jmlh_retribusi']
        );

        $data = [
            'billing_id' => $permohonan['t_kodebilling'],
            'nama_wr' => $permohonan['pemohon']['t_nama_pemohon'],
            'alamat_wr' => $permohonan['pemohon']['t_jalan_pemohon'] . ', ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ', ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ', ' . $permohonan['pemohon']['t_kabupaten_pemohon'],
            'tahun_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('Y'),
            'bulan_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('m'),
            'tagihan_pokok' => $permohonan['t_jmlh_retribusi'],
            'jenis_izin' => $permohonan['jenisperizinan']['s_namaperizinan'],
            'tanggal_jatuh_tempo' => $permohonan['validasi']['t_tgljatuhtempo'],
            'denda' => $cekDenda['denda'],
        ];

        if (!is_null($permohonan['pembayaran'])) {
            $data['tgl_bayar'] = $permohonan['pembayaran']['t_tglpembayaran'];

            $response = [
                'data' => $data,
                'success' => true,
                'code' => 422,
                'mode' => 'INQ',
                'message' => 'Tagihan sudah dibayarkan'
            ];
        } else {

            $response = [
                'data' => $data,
                'success' => true,
                'code' => 200,
                'mode' => 'INQ',
                'message' => 'Success'
            ];
        }


        return response()->json($response, 200);
    }

    public function payment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'billing_id' => 'required|digits:12',
            'amount' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => $validator->errors(),
                'success' => false,
                'code' => 422,
                'mode' => 'PAY',
                'message' => 'Request tidak dapat diprosess'
            ], 200);
        }

        $pembayaran = new Pembayaran;
        $permohonan = Permohonan::with(['pemohon', 'validasi', 'jenisperizinan', 'pembayaran'])
            ->where('t_kodebilling', $request->billing_id)
            // ->doesntHave('pembayaran')
            ->first();
        $cekDenda = $this->cekDenda($permohonan['validasi']['t_tgljatuhtempo'], Carbon::now()->format('Y-m-d'), $permohonan['t_jmlh_retribusi']);
        $totYangHarusDibayar = $permohonan['t_jmlh_retribusi'] + $cekDenda['denda'];

        if ($totYangHarusDibayar != $request->amount) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'mode' => 'PAY',
                'message' => 'Jumlah Pembayaran tidak sama dengan Tagihan'
            ], 200);
        }


        if (!is_null($permohonan['pembayaran'])) {
            $data = [
                'billing_id' => $permohonan['t_kodebilling'],
                'nama_wr' => $permohonan['pemohon']['t_nama_pemohon'],
                'alamat_wr' => $permohonan['pemohon']['t_jalan_pemohon'] . ', ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ', ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ', ' . $permohonan['pemohon']['t_kabupaten_pemohon'],
                'tahun_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('Y'),
                'bulan_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('m'),
                'tagihan_pokok' => $permohonan['t_jmlh_retribusi'],
                'jenis_izin' => $permohonan['jenisperizinan']['s_namaperizinan'],
                'tanggal_jatuh_tempo' => $permohonan['validasi']['t_tgljatuhtempo'],
                'denda' => $cekDenda['denda'],
                'tgl_bayar' => $permohonan['pembayaran']['t_tglpembayaran']
            ];

            $response = [
                'data' => $data,
                'success' => true,
                'code' => 422,
                'mode' => 'PAY',
                'message' => 'Tagihan sudah dibayarkan'
            ];
            return response()->json($response, 200);
        }

        $attr = [
            "uuid" => Uuid::uuid4()->getHex(),
            "t_idpermohonan" => $permohonan->id,
            "t_nobukti" => $pembayaran->max('t_nobukti') + 1,
            "t_tglpembayaran" => Carbon::now(),
            "t_via_pembayaran" => 1,
            "t_jmlhpembayaran" => $request->amount
        ];

        $pembayaran->create($attr);
        $permohonan->update(['t_status_permohonan' => 5]);

        $data = [
            'billing_id' => $permohonan['t_kodebilling'],
            'nama_wr' => $permohonan['pemohon']['t_nama_pemohon'],
            'alamat_wr' => $permohonan['pemohon']['t_jalan_pemohon'] . ', ' . $permohonan['pemohon']['t_kelurahan_pemohon'] . ', ' . $permohonan['pemohon']['t_kecamatan_pemohon'] . ', ' . $permohonan['pemohon']['t_kabupaten_pemohon'],
            'tahun_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('Y'),
            'bulan_retribusi' => Carbon::parse($permohonan['validasi']['t_tglvalidasi_pejabat'])->format('m'),
            'tagihan_pokok' => $permohonan['t_jmlh_retribusi'],
            'jenis_izin' => $permohonan['jenisperizinan']['s_namaperizinan'],
            'tanggal_jatuh_tempo' => $permohonan['validasi']['t_tgljatuhtempo'],
            'denda' => $cekDenda['denda'],
        ];

        $response = [
            'data' => $data,
            'success' => true,
            'code' => 200,
            'mode' => 'PAY',
            'message' => 'Success'
        ];

        return response()->json($response, 200);
    }

    public function reversal(Request $request)
    {
        return response()->json([], 200);
    }

    function cekDenda($tgl_jatuh_tempo, $now, $jml)
    {
        $date_tempo = $tgl_jatuh_tempo;
        $date_bayar = $now;
        $ts1 = strtotime($date_tempo);
        $ts2 = strtotime($date_bayar);

        $year1 = date('Y', $ts1);
        $year2 = date('Y', $ts2);

        $month1 = date('m', $ts1);
        $month2 = date('m', $ts2);

        $day1 = date('d', $ts1);
        $day2 = date('d', $ts2);
        if ($day1 < $day2) {
            $add_months = 1;
        } else {
            $add_months = 0;
        }

        $months = (($year2 - $year1) * 12) + ($month2 - $month1 + $add_months);
        if ($months > 24) {
            $months = 24;
            $denda = $months * 2 / 100 * $jml;
        } elseif ($months <= 0) {
            $months = 0;
            $months = $months * 2 / 100 * $jml;
        } else {
            $denda = $months * 2 / 100 * $jml;
        }

        return [
            'bulan' => $months,
            'denda' => $denda ?? 0,
        ];
    }
}
