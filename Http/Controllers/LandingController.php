<?php

namespace App\Http\Controllers;

use App\Models\Pengesahan\Pengesahan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisPerizinan;
use App\Models\Validasi\ValidasiPejabat;
use App\Models\View\TrackingView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

use function PHPUnit\Framework\isNull;
use Dacastro4\LaravelGmail\Services\Message\Mail;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index()
    {
        return view('welcome', [
            'countPermohonan' =>  Permohonan::where('t_tahap_pendaftaran', 5)->count(),
            'countValidasi' => ValidasiPejabat::whereNotNull('id')->count(),
            'countIzinTerbit' => Pengesahan::whereNotNull('id')->count(),
        ]);
    }

    public function datagrid(Request $request)
    {
        $response = new JenisPerizinan();
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('s_nourut', 'desc');
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response->where('s_jenisizin', '1');
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $isDisable = isNull($v->dasarHukum) ? 'disabled' : '';
            $urlFile = isNull($v->dasarHukum) ? '#'
                : asset('storage/' . $v->dasarHukum->s_dir_file);

            $dataArr[] = [
                'namaperizinan' => $v['s_namaperizinan'],
                'regulasi' => '<a href="' . $urlFile . '" class="btn btn-xs btn-primary ' . $isDisable . '" target="_blank"><i class="fa fa-file-text"></i> Dasar Hukum </a>',
            ];
        }
        $response = [
            'data' => [
                'content' => $dataArr,
                'number' => $response->currentPage() - 1,
                'size' => $response->perPage(),
                'first' => $response->onFirstPage(),
                'last' => $response->lastPage() == $response->currentPage() ? true : false,
                'totalPages' => $response->lastPage(),
                'numberOfElements' => $response->count(),
                'totalElements' => $response->total()
            ]
        ];
        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function datagrid2(Request $request)
    {
        $response = new JenisPerizinan();
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('s_nourut', 'desc');
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response->where('s_jenisizin', '2');
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'namaperizinan' => $v['s_namaperizinan'],
                'regulasi' => '<a href="' . asset('storage/' . optional($v->dasarHukum)->s_dir_file) . '" class="btn btn-xs btn-primary" target="_blank"><i class="fa fa-file-text"></i> Dasar Hukum </a>',
            ];
        }
        $response = [
            'data' => [
                'content' => $dataArr,
                'number' => $response->currentPage() - 1,
                'size' => $response->perPage(),
                'first' => $response->onFirstPage(),
                'last' => $response->lastPage() == $response->currentPage() ? true : false,
                'totalPages' => $response->lastPage(),
                'numberOfElements' => $response->count(),
                'totalElements' => $response->total()
            ]
        ];

        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function getData(Request $request)
    {

        $rules = [
            't_nopermohonan' => 'required'
        ];

        try {

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                $response = [
                    "status" => 400,
                    "message" => $validator->errors()->first()
                ];
            } else {
                $permohonan = (new TrackingView())->getdata($request);

                if ($permohonan) {
                    $nopermohonan = date('Ym', strtotime($permohonan->t_tglpermohonan)) . str_pad($permohonan->t_nopermohonan, 6, '0', STR_PAD_LEFT);
                    $response = [
                        "status" => 200,
                        "message" => 'Success',
                        "data" => $permohonan,
                        "nopermohonan" => $nopermohonan,
                    ];
                } else {
                    $response = [
                        "status" => 404,
                        "message" => 'Permohonan Tidak Ditemukan.'
                    ];
                }
            }
        } catch (Throwable $e) {
            $response = [
                "status" => 500,
                "message" => $e->getMessage()
            ];
        }

        return response()->json($response);
    }

    public function verifikasiDokumen(Permohonan $permohonan)
    {
        // dd($permohonan->jenisperizinan);
        return view('verifkasi-dokumen', [
            'permohonan' => $permohonan
        ]);
    }
}
