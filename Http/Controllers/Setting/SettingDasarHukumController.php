<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\DasarHukumRequest;
use App\Models\Dropdown\Status;
use App\Models\Setting\DasarHukum;
use App\Models\Setting\JenisPerizinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;
use Throwable;

class SettingDasarHukumController extends Controller
{
    public function __construct() {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-dasar-hukum.index', [
            'dasarhukum' => new DasarHukum(),
            'jenis' => JenisPerizinan::orderBy('id', 'asc')->get(),
            'status' => Status::orderBy('s_id_status', 'asc')->get()
        ]);
    }

    public function edit(DasarHukum $dasarHukum, string $uuid)
    {
        return view('setting-dasar-hukum.edit', [
            'dasarhukum' => $dasarHukum::where('uuid', $uuid)->first(),
            'jenis' => JenisPerizinan::orderBy('id', 'asc')->get(),
            'status' => Status::orderBy('s_id_status', 'asc')->get(),
            'submit' => 'Update'
        ]);
    }

    public function store(DasarHukumRequest $dasarHukumRequest)
    {

        $attr = $dasarHukumRequest->validated();

        try {

            if($dasarHukumRequest->hasFile('s_dir_file')){
                $files = $dasarHukumRequest->file('s_dir_file');
                $destinationPath = 'upload/dasar-hukum';
                $file = Storage::putFile($destinationPath, $files);

                $attr['s_dir_file'] = $file;
            }

            $attr['uuid'] = Uuid::uuid4()->getHex();
            DasarHukum::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-dasar-hukum');
    }

    public function update(DasarHukumRequest $dasarHukumRequest, string $uuid)
    {
        $attr = $dasarHukumRequest->validated();
        try {

            $dasarhukum = DasarHukum::where('uuid', $uuid)->first();

            if($dasarHukumRequest->hasFile('s_dir_file')){
                Storage::delete($dasarhukum->s_dir_file);
                $files = $dasarHukumRequest->file('s_dir_file');
                $destinationPath = 'upload/dasar-hukum';
                $file = Storage::putFile($destinationPath, $files);

                $attr['s_dir_file'] = $file;
            }

            DasarHukum::where('uuid', $uuid)->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Exception $ex) {
            report($ex);
            session()->flash('error', 'Data gagal diupdate.');
        }
        return redirect('setting-dasar-hukum');
    }

    public function datagrid(Request $request)
    {
        $response = DasarHukum::select('s_dasar_hukum.id', 's_dasar_hukum.uuid', 's_dasar_hukum.s_tahun', 's_dasar_hukum.s_keterangan', 's_jenisperizinan.s_namaperizinan')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 's_dasar_hukum.s_idperizinan');
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('id', 'desc');
        }
        if ($request['filter']['jenisperizinan'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['jenisperizinan'] . "%");
        }
        if ($request['filter']['keterangan'] != null) {
            $response = $response->where('s_keterangan', 'ilike', "%" . $request['filter']['keterangan'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'namaperizinan' => $v['s_namaperizinan'],
                'keterangan' => $v['s_keterangan'],
                'tahun' => $v['s_tahun'],
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-dasar-hukum/edit/' . $v['uuid'] . '',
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

    public function detail(Request $request)
    {
        $detail = DasarHukum::select('s_dasar_hukum.id', 's_dasar_hukum.s_keterangan', 's_jenisperizinan.s_namaperizinan')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 's_dasar_hukum.s_idperizinan')
            ->where('s_dasar_hukum.id', '=', $request->query('id'))->get();
        return response()->json(
            $detail,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function destroy(Request $request)
    {
        // dd($request);
        $dasarhukum = DasarHukum::where('id', $request->query('id'))->first();
        Storage::delete($dasarhukum->s_dir_file);
        DasarHukum::where('id', $request->query('id'))->delete();
    }
}
