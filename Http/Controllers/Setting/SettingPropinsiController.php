<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\PropinsiRequest;
use App\Http\Traits\RajaapiTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Setting\Propinsi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SettingPropinsiController extends Controller
{
    use RajaapiTrait, ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    // public function index()
    // {
    //     return view('setting-kecamatan.index');
    // }

    public function create()
    {
        return view('setting-provinsi.create');
    }

    public function store(PropinsiRequest $request)
    {
        $attr = $request->except('_token');

        try {
            Propinsi::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kecamatan');
    }

    public function detail(Propinsi $kecamatan)
    {
        return response()->json([
            'success' => true,
            'data' => $kecamatan->toArray()
        ], 200);
    }

    public function edit(Propinsi $kecamatan)
    {
        return view('setting-provinsi.edit', [
            'kecamatan' => $kecamatan,
        ]);
    }

    public function update(PropinsiRequest $request, Propinsi $kecamatan)
    {
        $attr = $request->except('_token');

        try {
            $kecamatan->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kecamatan');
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

        $propins = new Propinsi();
        $getPropins = $this->getPropinsi(
            $request->session()->get('rajaapi_token')
        );

        foreach ($getPropins->data as $i => $propinsi) {
            $cekPropinsi = $propins->where('s_kode_propinsi', $propinsi->id)->first();
            if (!$cekPropinsi) {
                $propins->create([
                    'id' => $propinsi->id,
                    's_kode_propinsi' => $propinsi->id,
                    's_nama_propinsi' => $propinsi->name
                ]);
            }
        }

        return response()->json(['success' => true], 200);
    }

    public function ajax(Request $request)
    {
        $this->getToken($request);

        $getPropins = $this->getPropinsi(
            $request->session()->get('rajaapi_token')
        );

        return response()->json([
            'success' => true,
            'data' => $getPropins->data
        ], 200);
    }

    public function datagrid(Request $request)
    {
        $data = Propinsi::orderBy('id');
        if ($request['filter']['s_kode_propinsi'] != null) {
            $data = $data->where('s_kode_propinsi', 'ilike', "%" . $request['filter']['s_kode_propinsi'] . "%");
        }

        if ($request['filter']['s_nama_propinsi'] != null) {
            $data = $data->where('s_nama_propinsi', 'ilike', "%" . $request['filter']['s_nama_propinsi'] . "%");
        }

        $response = empty($request['sorting']) ?
            $data->orderBy('id', 'asc') :
            $data->orderBy($request['sorting']['key'], $request['sorting']['order']);

        $response = $data->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $i => $v) {

            $dataArr[] = [
                's_kode_propinsi' => $v->s_kode_propinsi,
                's_nama_propinsi' => $v->s_nama_propinsi,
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
