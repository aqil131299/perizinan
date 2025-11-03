<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\KecamatanRequest;
use App\Http\Traits\RajaapiTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Setting\Kabkota;
use App\Models\Setting\Kecamatan;
use App\Models\Setting\Pemda;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SettingKecamatanController extends Controller
{
    use RajaapiTrait, ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-kecamatan.index');
    }

    public function create()
    {
        return view('setting-kecamatan.create');
    }

    public function store(KecamatanRequest $request)
    {
        $attr = $request->except('_token');

        try {
            Kecamatan::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kecamatan');
    }

    public function detail(Kecamatan $kecamatan)
    {
        return response()->json([
            'success' => true,
            'data' => $kecamatan->toArray()
        ], 200);
    }

    public function edit(Kecamatan $kecamatan)
    {
        return view('setting-kecamatan.edit', [
            'kecamatan' => $kecamatan,
        ]);
    }

    public function update(KecamatanRequest $request, Kecamatan $kecamatan)
    {
        $attr = $request->except('_token');

        try {
            $kecamatan->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-kecamatan');
    }

    public function delete($id)
    {
        try {
            Kecamatan::where('id', $id)->delete();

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

    public function ajax(Request $request)
    {
        $this->getToken($request);

        $getKecamatan = $this->getKecamatan(
            $request->session()->get('rajaapi_token'),
            $request->kabupaten_id
        );

        return response()->json([
            'success' => true,
            'data' => $getKecamatan->data
        ], 200);
    }

    public function sync(Request $request)
    {
        $this->getToken($request);

        $pemda = Pemda::selectRaw("s_kodeprovinsi || s_kodekabkot as kodekabkot")->first()->toArray();

        $kecamatans = new Kecamatan;

        // foreach ($kabkotas as $r) {
            $getKecamatans = $this->getKecamatan(
                $request->session()->get('rajaapi_token'),
                $pemda['kodekabkot']
            );

            foreach ($getKecamatans->data as $i => $kecamatan) {
                $cekKecamatan = $kecamatans->where('s_kode_kecamatan', $kecamatan->id)->first();
                if (!$cekKecamatan) {
                    $kecamatans->create([
                        // 's_kabkotaid' => $pemda['kodekabkot'],
                        's_kode_kecamatan' => $kecamatan->id,
                        's_nama_kecamatan' => $kecamatan->name
                    ]);
                }
            }
        // }

        return response()->json(['success' => true], 200);
    }

    public function datagrid(Request $request)
    {
        $data = Kecamatan::orderBy('id');

        $response = $data->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $i => $v) {

            $dataArr[] = [
                'kdkecamatan' => $v->s_kode_kecamatan,
                'namarekening' => $v->s_nama_kecamatan,
                'jenisperizinan' => "Latitude: " . $v->s_latitude . "<br>Longitude: " . $v->s_longitude,
                'updated_at' => Carbon::parse($v->updated_at)->format('d-m-Y'),
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => route('setting-kecamatan.edit', $v->id),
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
