<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\KelurahanRequest;
use App\Http\Traits\RajaapiTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Setting\Kecamatan;
use App\Models\Setting\Kelurahan;
use App\Models\Setting\Pemda;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SettingKelurahanController extends Controller
{
    use RajaapiTrait, ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-kelurahan.index', [
            'kecamatan' => Kecamatan::orderBy('id')->get(['id', 's_nama_kecamatan'])->toArray()
            // 'kecamatan' => []
        ]);
    }

    public function create()
    {
        return view('setting-kelurahan.create', [
            'kecamatans' => Kecamatan::orderBy('id')->get(['id', 's_nama_kecamatan'])->toArray()
        ]);
    }

    public function store(KelurahanRequest $request)
    {
        $attr = $request->except('_token');

        try {
            Kelurahan::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kelurahan');
    }

    public function edit(Kelurahan $kelurahan)
    {
        return view('setting-kelurahan.edit', [
            'kelurahan' => $kelurahan,
            'kecamatans' => Kecamatan::orderBy('id')->get(['id', 's_nama_kecamatan'])->toArray()
        ]);
    }

    public function update(KelurahanRequest $request, Kelurahan $kelurahan)
    {
        $attr = $request->except('_token');

        try {
            $kelurahan->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kelurahan');
    }

    public function ajax(Request $request)
    {
        $this->getToken($request);

        $getKelurahan = $this->getKelurahan(
            $request->session()->get('rajaapi_token'),
            $request->kecamatan_id
        );

        return response()->json([
            'success' => true,
            'data' => $getKelurahan->data
        ], 200);
    }

    public function sync(Request $request)
    {
        $this->getToken($request);

        $kecamatans = Kecamatan::get();
        $kelurahans = new Kelurahan();

        foreach ($kecamatans as $r) {
            $getKelurahans = $this->getKelurahan(
                $request->session()->get('rajaapi_token'),
                $r['s_kode_kecamatan']
            );

            if ($getKelurahans->success) {
                foreach ($getKelurahans->data as $i => $kelurahan) {
                    $cekKelurahan = $kelurahans->where('s_kode_kelurahan', $kelurahan->id)->first();
                    if (!$cekKelurahan) {
                        $kelurahans->create([
                            's_kecamatanid' => $r['id'],
                            's_kode_kelurahan' => $kelurahan->id,
                            's_nama_kelurahan' => $kelurahan->name
                        ]);
                    }
                }
            }
            // sleep(3);
        }

        return response()->json($getKelurahans, 200);
    }

    public function datagrid(Request $request)
    {
        $data = new Kelurahan();
        $data = $data->select(
            's_kelurahan.id',
            's_kecamatanid',
            's_nama_kelurahan',
            's_kode_kelurahan',
            's_kelurahan.s_latitude',
            's_kelurahan.s_longitude',
            's_nama_kecamatan'
        );

        $data = $data->join('s_kecamatan', 's_kecamatan.id', '=', 's_kelurahan.s_kecamatanid');

        if ($request['filter']['kecamatanid'] != null) {
            $data = $data->where('s_kecamatanid', '=', $request['filter']['kecamatanid']);
        }

        if ($request['filter']['id'] != null) {
            $data = $data->where('s_kelurahan.id', 'ilike', "%" . $request['filter']['id'] . "%");
        }

        if ($request['filter']['nama_kelurahan'] != null) {
            $data = $data->where('s_nama_kelurahan', 'ilike', "%" . $request['filter']['nama_kelurahan'] . "%");
        }

        $response = empty($request['sorting']) ?
            $data->orderBy('id', 'asc') :
            $data->orderBy($request['sorting']['key'], $request['sorting']['order']);

        $response = $data->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $i => $v) {
            $dataArr[] = [
                'namakecamatan' => $v->s_nama_kecamatan,
                's_kode_kelurahan' => $v->s_kode_kelurahan,
                's_nama_kelurahan' => $v->s_nama_kelurahan,
                'jenisperizinan' => "Latitude: " . $v->s_latitude . "<br>Longitude: " . $v->s_longitude,
                'updated_at' => Carbon::parse($v->updated_at)->format('d-m-Y'),
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => '/setting-kelurahan/' . $v->id . '/edit',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'delete',
                        'actionUrl' => 'javascript:showDeleteDialog(' . $v['id'] . ')',
                        'actionActive' => true
                    ]
                ]
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);
        return response()->json($response, 200);
    }

    public function getComboKelurahan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kecamatanid' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 200);
        }

        $response = Kelurahan::where('s_kecamatanid', $request->kecamatanid)
            ->get(['id', 's_nama_kelurahan'])->toArray();

        return response()->json($response, 200);
    }
}
