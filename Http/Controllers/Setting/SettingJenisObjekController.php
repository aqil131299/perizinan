<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\JenisObjekRequest;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Dropdown\JenisIzin;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\JenisPerizinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Ramsey\Uuid\Uuid;

class SettingJenisObjekController extends Controller
{
    use ResponseDatagrid;

    // public function __construct()
    // {
    //     $this->middleware('auth');
    // }

    public function index()
    {
        return view('setting-jenis-objek.index', [
            'jenisPerizinan' => JenisPerizinan::get()->toArray(),
            'jenisObjekPerizinan' => new JenisObjek()
        ]);
    }

    public function create()
    {
        return view('setting-jenis-objek.create', [
            'jenisPerizinan' => JenisPerizinan::get()->toArray(),
            'jenisObjekPerizinan' => new JenisObjek()
        ]);
    }

    public function store(JenisObjekRequest $request)
    {
        $attr = $request->except(['_token', 's_idperizinan']);
        $jenisObjek = new JenisObjek;
        $idperizinan = array_map('intval', $request->s_idperizinan);
        try {
            $attr['uuid'] = Uuid::uuid4()->getHex();

            if (isset($attr['id_list_data']) && isset($attr['val_list_data'])) {
                $s_list_data = [];
                foreach ($attr['id_list_data'] as $i => $v) {
                    array_push($s_list_data, ["id" => $v, "name" => $attr['val_list_data'][$i]]);
                }

                $finalAttr = [
                    // "s_idperizinan" => $attr['s_idperizinan'],
                    "s_field_name" => $attr['s_field_name'],
                    "s_label" => $attr['s_label'],
                    "s_input_type" => $attr['s_input_type'],
                    "s_data_input_type" => null,
                    "s_is_active" => $attr['s_is_active'],
                    "s_list_data" => json_encode($s_list_data),
                    "uuid" => Uuid::uuid4()->getHex(),
                ];

                $objek = $jenisObjek->create($finalAttr);
            } else {
                $objek = $jenisObjek->create($attr);
            }

            $objek->perizinan()->sync($idperizinan);
            session()->flash('success', 'Data Berhasil Disimpan.');
        } catch (\Throwable $th) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
            Log::error($th);
        }

        return redirect('setting-jenis-objek');
    }

    public function edit(string $uuid)
    {

        return view('setting-jenis-objek.edit', [
            'jenisPerizinan' => JenisPerizinan::get()->toArray(),
            'jenisObjekPerizinan' => JenisObjek::firstWhere('uuid', $uuid)
        ]);
    }

    public function update(JenisObjekRequest $request, string $uuid)
    {
        $attr = $request->except(['_token', 's_idperizinan']);
        $jenisObjek = new JenisObjek;
        $idperizinan = array_map('intval', $request->s_idperizinan);

        try {
            if (isset($attr['id_list_data']) && isset($attr['val_list_data'])) {
                $s_list_data = [];
                foreach ($attr['id_list_data'] as $i => $v) {
                    array_push($s_list_data, ["id" => $v, "name" => $attr['val_list_data'][$i]]);
                }

                $finalAttr = [
                    // "s_idperizinan" => $attr['s_idperizinan'],
                    "s_field_name" => $attr['s_field_name'],
                    "s_label" => $attr['s_label'],
                    "s_input_type" => $attr['s_input_type'],
                    "s_data_input_type" => null,
                    "s_is_active" => $attr['s_is_active'],
                    "s_list_data" => json_encode($s_list_data),
                ];

                $objek = $jenisObjek->where('uuid', $uuid)->update($finalAttr);
            } else {
                $objek = $jenisObjek->where('uuid', $uuid)->update($attr);
            }
            $objek = JenisObjek::where('uuid', $uuid)->first();
            $objek->perizinan()->sync($idperizinan);
            session()->flash('success', 'Data Berhasil Disimpan.');
        } catch (\Throwable $th) {
            dd($th);
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-jenis-objek');
    }

    public function dataGrid(Request $request)
    {
        $response = new JenisObjek();
        $response = $response->with('perizinan');

        $response = !empty($request['sorting']) ?
            $response->orderBy($request['sorting']['key'], $request['sorting']['order']) :
            $response->orderBy('id', 'asc');

        $response->when(!empty($request['filter']['idperizinan']), function ($q) use ($request) {
            $q->whereHas('perizinan', function($qry) use ($request) {
                $qry->where('id', '=', $request['filter']['idperizinan']);
            });
        });

        if (!empty($request['filter']['is_active'])) {
            $response->where('s_is_active', $request['filter']['is_active']);
        }

        if (!empty($request['filter']['label_objek'])) {
            $response->where('s_label', 'ilike', "%" . $request['filter']['label_objek'] . "%");
        }
        // $response->dd();

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $key => $val) {

            $listIzin = [];
            if ($val->perizinan->count() != 0) {
                foreach ($val->perizinan as $row) {
                    array_push($listIzin, $row['s_namaperizinan']);
                }
            }

            $dataArr[] = [
                'namafield' => $val->s_field_name,
                'labelobjek' => $val->s_label,
                'jenisizin' => implode(", ", $listIzin),
                'status' => $val->s_is_active ? 'Aktif' : 'Tidak Aktif',
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-jenis-objek/edit/' . $val['uuid'] . '',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'delete',
                        'actionUrl' => 'javascript:showDeleteDialog(' . $val['id'] . ')',
                        'actionActive' => true
                    ]
                ]
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function delete(JenisObjek $objekIzin)
    {
        try {
            JenisObjek::where('uuid', $objekIzin->uuid)->delete();
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus!'
            ], 200);
        } catch (\Throwable $th) {
            report($th);
            return response()->json([
                'success' => false,
                'message' => 'Data gagal dihapus!'
            ], 200);
        }
    }
}
