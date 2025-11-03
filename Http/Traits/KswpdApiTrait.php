<?php

namespace App\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * KSWPD API PBB
 */

trait KswpdApiTrait
{
    // private $apiUrl = 'http://103.175.202.27:8080/api.kswp/public/api';
    private $apiUrl = 'http://103.175.202.78:8099/api';
    // private $apiUrl = 'http://php74.server.test/api.kswp/public/api';

    public function getToken()
    {
        try {

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $this->apiUrl . '/login',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "username" : "perizinan",
                "password" : "rahasia"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);
            curl_close($curl);
            $response = json_decode($response);

            $res = $response->data->access_token;
        } catch (\Throwable $th) {
            $res = $th->getMessage();
        }

        return $res;
    }

    public function getPbb($nop)
    {
        try {
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $this->apiUrl . '/pbbByNop',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "nop" : "' . $nop . '"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $this->getToken(),
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);

            $res = json_decode($response, true);
        } catch (\Throwable $th) {
            log($th->getMessage());
            $res = $th->getMessage();
        }

        return $res;
    }

    public function getObjekPbb($nop)
    {
        $response = Http::withToken($this->getToken())
            ->timeout(10)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($this->apiUrl . '/getObjekPbb', [
                'nop' => $nop
            ]);

        if (!$response->successful()) {
            Log::error('Status' . $response->status());
            return response()->json([
                'success' => false,
                'messeage' => 'Terjadi Gangguan',
            ], 200);
        }

        return $response->json();
    }

    public function getBphtb($nik)
    {
        try {

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $this->apiUrl . '/bphtb',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "nik" : "' . $nik . '"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $this->getToken(),
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);

            $res = json_decode($response, true);
        } catch (\Throwable $th) {
            log($th->getMessage());

            $res = $th->getMessage();
        }

        return $res;
    }

    public function getPdl($jenis, $npwpd)
    {
        try {

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $this->apiUrl . '/pdl',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "jenispajak" : "' . $jenis . '",
                "npwpd" : "' . $npwpd . '"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $this->getToken(),
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);

            $res = json_decode($response, true);
        } catch (\Throwable $th) {
            log($th->getMessage());

            $res = $th->getMessage();
        }

        return $res;
    }

    public function getApiResponse(Request $request)
    {
        // HOTEL
        $response_hotel = $this->getPdl(1, $request->t_npwpd);
        $response_hotel_grid = '';
        if ($response_hotel == null) {
            $jmlhHotel = 0;
            $response_hotel_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_hotel['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_hotel['data']['pdl'] as $key => $v) {
                    $response_hotel_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhHotel = $jmlhpajak;
                $response_hotel_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhHotel = 0;
                $response_hotel_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        // RESTORAN
        $response_resto = $this->getPdl(2, $request->t_npwpd);
        $response_resto_grid = '';
        if ($response_resto == null) {
            $jmlhResto = 0;
            $response_resto_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_resto['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_resto['data']['pdl'] as $key => $v) {
                    $response_resto_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhResto = $jmlhpajak;
                $response_resto_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhResto = 0;
                $response_resto_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        // HIBURAN
        $response_hiburan = $this->getPdl(3, $request->t_npwpd);
        $response_hiburan_grid = '';
        if ($response_hiburan == null) {
            $jmlhHiburan = 0;
            $response_hiburan_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_hiburan['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_hiburan['data']['pdl'] as $key => $v) {
                    $response_hiburan_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhHiburan = $jmlhpajak;
                $response_hiburan_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhHiburan = 0;
                $response_hiburan_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        // REKLAME
        $response_reklame = $this->getPdl(4, $request->t_npwpd);
        $response_reklame_grid = '';
        if ($response_reklame == null) {
            $jmlhReklame = 0;
            $response_reklame_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_reklame['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_reklame['data']['pdl'] as $key => $v) {
                    $response_reklame_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhReklame = $jmlhpajak;
                $response_reklame_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhReklame = 0;
                $response_reklame_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        // PPJ
        $response_ppj = $this->getPdl(5, $request->t_npwpd);
        $response_ppj_grid = '';
        if ($response_ppj == null) {
            $jmlhPpj = 0;
            $response_ppj_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_ppj['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_ppj['data']['pdl'] as $key => $v) {
                    $response_ppj_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhPpj = $jmlhpajak;
                $response_ppj_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhPpj = 0;
                $response_ppj_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        // MBLB
        $response_mblb = $this->getPdl(6, $request->t_npwpd);
        $response_mblb_grid = '';
        if ($response_mblb == null) {
            $jmlhMblb = 0;
            $response_mblb_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_mblb['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_mblb['data']['pdl'] as $key => $v) {
                    $response_mblb_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhMblb = $jmlhpajak;
                $response_mblb_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhMblb = 0;
                $response_mblb_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        //PARKIR
        $response_parkir = $this->getPdl(7, $request->t_npwpd);
        $response_parkir_grid = '';
        if ($response_parkir == null) {
            $jmlhParkir = 0;
            $response_parkir_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_parkir['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_parkir['data']['pdl'] as $key => $v) {
                    $response_parkir_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhParkir = $jmlhpajak;
                $response_parkir_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhParkir = 0;
                $response_parkir_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        //AIR TABAH
        $response_airtanah = $this->getPdl(8, $request->t_npwpd);
        $response_airtanah_grid = '';
        if ($response_airtanah == null) {
            $jmlhAirtanah = 0;
            $response_airtanah_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_airtanah['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_airtanah['data']['pdl'] as $key => $v) {
                    $response_airtanah_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhAirtanah = $jmlhpajak;
                $response_airtanah_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhAirtanah = 0;
                $response_airtanah_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        //WALET
        $response_walet = $this->getPdl(9, $request->t_npwpd);
        $response_walet_grid = '';
        if ($response_walet == null) {
            $jmlhWalet = 0;
            $response_walet_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_walet['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_walet['data']['pdl'] as $key => $v) {
                    $response_walet_grid .= '<tr>
                    <td class="text-center">' . $v['jenispajak'] . '</td>
                    <td class="text-center">' . $v['namaobjek'] . '</td>
                    <td class="text-center">' . $v['periodepajak'] . '</td>
                    <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                    <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['jmlhpajak'];
                }
                $jmlhWalet = $jmlhpajak;
                $response_walet_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhWalet = 0;
                $response_walet_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        //BPHTB
        $response_bphtb = $this->getBphtb($request->t_nik);

        $response_bphtb_grid = '';
        if ($response_bphtb == null) {
            $jmlhBphtb = 0;
            $response_bphtb_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
        } else {
            if ($response_bphtb['success'] == true) {
                $jmlhpajak = 0;
                foreach ($response_bphtb['data']['spt'] as $key => $v) {
                    $response_bphtb_grid .= '<tr>
                    <td class="text-left">' . $v['s_namajenistransaksi'] . '</td>
                    <td class="text-center">' . $v['t_periodespt'] . '</td>
                    <td class="text-center">' . $v['t_nopbphtbsppt'] . '</td>
                    <td class="text-center">' . $v['t_thnsppt'] . '</td>
                    <td class="text-right">' . number_format($v['t_totalspt']) . '</td>
                    </tr>';
                    $jmlhpajak += $v['t_totalspt'];
                }
                $jmlhBphtb = $jmlhpajak;
                $response_bphtb_grid .= '<tr class="bg-danger">
                    <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                    <th class="text-right">' . number_format($jmlhpajak) . '</th>
                    </tr>';
            } else {
                $jmlhBphtb = 0;
                $response_bphtb_grid .= '<tr><td class="text-center" colspan="5">TIdak Ada Data</td></tr>';
            }
        }

        //PBB
        $response_pbb = $this->getPbb(str_replace('.', '', $request->t_noppbb_objek));
        $response_pbb_grid = '';
        if ($response_pbb == null) {
            $jmlhPbb = 0;
            $response_pbb_grid = '<span class="text-red">Server Error</span>';
        } else {

            if ($response_pbb['success'] == true) {
                $jmlhPbb = $response_pbb['tot_tunggaka'];
                foreach ($response_pbb['data'] as $key => $v) {
                    $response_pbb_grid .= '<table class="table table-sm table-striped table-bordered" cellspacing="2" cellpadding="2" border="1" width="100%" style="border-collapse: collapse;font-size: 10pt;">
                    <thead>
                        <tr>
                            <th colspan="5" class="text-left">NOP : ' . $v['kd_propinsi'] . '.' . $v['kd_dati2'] . '.' . $v['kd_kecamatan'] . '.' . $v['kd_kelurahan'] . '.' . $v['kd_blok'] . '.' . $v['no_urut'] . '.' . $v['kd_jns_op'] . '</th>
                        </tr>
                        <tr class="bg-primary">
                            <th>Tahun</th>
                            <th>Tgl Jatuh Tempo</th>
                            <th>Pokok</th>
                            <th>Denda</th>
                            <th>Jmlh Tunggakan</th>
                        </tr>
                    </thead>
                    <tbody>';
                    if ($v['tunggakan'] == []) {
                        $response_pbb_grid .= '<tr><td colspan="5" class="text-center">Tidak ada tunggakan</td></tr>';
                    } else {
                        foreach ($v['tunggakan'] as $key => $row) {
                            # code...
                            $response_pbb_grid .= '<tr>
                                <td class="text-center">' . $row['thn_pajak'] . '</td>
                                <td class="text-center">' . date('d-m-Y', strtotime($row['tgl_jatuh_tempo_sppt'])) . '</td>
                                <td class="text-right">' . number_format($row['pokok']) . '</td>
                                <td class="text-right">' . number_format($row['denda']) . '</td>
                                <td class="text-right">' . number_format($row['jml_sppt']) . '</td>
                            </tr>';
                        }
                    }
                    $response_pbb_grid .= '</tbody>
                </table>';
                }
            } else {
                $jmlhPbb = 0;
                $response_pbb_grid = '<table cellspacing="2" cellpadding="2" border="1" width="100%" style="border-collapse: collapse;font-size: 10pt;">
                            <tr class="bg-header"><th>RINCIAN TUNGGAKAN</th></tr>
                            <tr><td>Tidak Ada Data</td></tr>
                            </table>';
            }
        }

        $arr = [
            "status" => 200,
            "message" => 'Success',
            "data" => [
                'hotel' => $jmlhHotel,
                'hotel_grid' => $response_hotel_grid,
                'resto' => $jmlhResto,
                'resto_grid' => $response_resto_grid,
                'hiburan' => $jmlhHiburan,
                'hiburan_grid' => $response_hiburan_grid,
                'reklame' => $jmlhReklame,
                'reklame_grid' => $response_reklame_grid,
                'ppj' => $jmlhPpj,
                'ppj_grid' => $response_ppj_grid,
                'mblb' => $jmlhMblb,
                'mblb_grid' => $response_mblb_grid,
                'parkir' => $jmlhParkir,
                'parkir_grid' => $response_parkir_grid,
                'airtanah' => $jmlhAirtanah,
                'airtanah_grid' => $response_airtanah_grid,
                'walet' => $jmlhWalet,
                'walet_grid' => $response_walet_grid,
                'bphtb' => $jmlhBphtb,
                'bphtb_grid' => $response_bphtb_grid,
                'pbb' => $jmlhPbb,
                'pbb_grid' => $response_pbb_grid
            ]
        ];

        return $arr;
    }
}
