<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\KabkotaRequest;
use App\Http\Traits\RajaapiTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Setting\Kabkota;
use App\Models\Setting\Propinsi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SettingKabkotController extends Controller
{
    use RajaapiTrait, ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-kabkota.index', [
            'propinsi' => Propinsi::get()
        ]);
    }

    public function create()
    {
        return view('setting-kabkota.create',[
            'propinsi' => Propinsi::get()
        ]);
    }

    public function store(KabkotaRequest $request)
    {
        $attr = $request->except('_token');

        try {
            Kabkota::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kabkota');
    }

    public function detail(Kabkota $kabkota)
    {
        return response()->json([
            'success' => true,
            'data' => $kabkota->toArray()
        ], 200);
    }

    public function edit(Kabkota $kabkota)
    {
        return view('setting-kabkota.edit', [
            'kabkota' => $kabkota,
        ]);
    }

    public function update(KabkotaRequest $request, Kabkota $kabkota)
    {
        $attr = $request->except('_token');

        try {
            $kabkota->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kabkota');
    }

    public function delete($id)
    {
        try {
            Propinsi::where('id', $id)->delete();

            $response = [
                'success' => true,
                'message' => 'Data brhasil dihapus'
            ];
        } catch (\Throwable $th) {
            Log::warning($th);
            $response = [
                'success' => false,
                'message' => 'Data gagal dihapus'
            ];
        }

        return response()->json($response, 200);
    }

    public function sync(Request $request)
    {
        $this->getToken($request);
        $propinsi = Propinsi::get();
        $kota = new Kabkota();

        foreach ($propinsi as $r) {
            $getKabkota = $this->getKabkota(
                $request->session()->get('rajaapi_token'),
                $r['s_kode_propinsi']
            );

            foreach ($getKabkota->data as $i => $kabkota) {
                $cekKabkota = $kota->where('s_kode_kabkota', $kabkota->id)->first();
                if (!$cekKabkota) {
                    $kota->create([
                        'id' => $kabkota->id,
                        's_propinsiid' => $r['s_kode_propinsi'],
                        's_kode_kabkota' => $kabkota->id,
                        's_nama_kabkota' => $kabkota->name,
                    ]);
                }
            }
        }

        return response()->json(['success' => true], 200);
    }

    public function ajax(Request $request)
    {
        $this->getToken($request);

        $getKabkota = $this->getKabkota(
            $request->session()->get('rajaapi_token'),
            $request->propinsi_id
        );

        return response()->json([
            'success' => true,
            'data' => $getKabkota->data
        ], 200);
    }

    public function datagrid(Request $request)
    {
        $data = new Kabkota();
        $data = $data->select(
            's_kabkota.id',
            's_nama_propinsi',
            's_kode_kabkota',
            's_nama_kabkota'
        );

        $data = $data->join('s_propinsi', 's_propinsi.id', '=', 's_kabkota.s_propinsiid');

        if ($request['filter']['s_propinsiid'] != null) {
            $data = $data->where('s_propinsiid', '=', $request['filter']['s_propinsiid']);
        }

        if ($request['filter']['s_kode_kabkota'] != null) {
            $data = $data->where('s_kode_kabkota', '=', $request['filter']['s_kode_kabkota']);
        }

        if ($request['filter']['s_nama_kabkota'] != null) {
            $data = $data->where('s_nama_kabkota', 'ilike', "%" . $request['filter']['s_nama_kabkota'] . "%");
        }

        $response = empty($request['sorting']) ?
            $data->orderBy('id', 'asc') :
            $data->orderBy($request['sorting']['key'], $request['sorting']['order']);

        $response = $data->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $i => $v) {

            $dataArr[] = [
                's_nama_propinsi' => $v->s_nama_propinsi,
                's_kode_kabkota' => $v->s_kode_kabkota,
                's_nama_kabkota' => $v->s_nama_kabkota,
                'updated_at' => Carbon::parse($v->updated_at)->format('d-m-Y'),
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => route('setting-propinsi.edit', $v->id),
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
}
