<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Rekening;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SettingRekeningController extends Controller
{
    use ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-rekening.index', [
            'jenis_perizinan' => JenisPerizinan::where('s_biayaretribusi', 2)->select('id', 's_namaperizinan')->get()->toArray()
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            's_idperizinan' => 'required',
            'korek' => 'required',
            's_namakorek' => 'required'
        ]);

        if ($validator->passes()) {

            $cekRekeningExist = Rekening::where('s_idperizinan', $request->s_idperizinan)->first();

            if ($cekRekeningExist) {
                return response()->json(['errors' => ['exist' => 'Rekening sudah ada']]);
            }

            $korek = explode('.', $request->korek);

            $attr = [
                's_idperizinan' => $request->s_idperizinan,
                's_tipekorek' => $korek[0],
                's_kelompokkorek' => $korek[1],
                's_jeniskorek' => $korek[2],
                's_objekkorek' => $korek[3],
                's_rinciankorek' => $korek[4],
                's_sub1korek' => $korek[5],
                's_sub2korek' => $korek[6],
                's_sub3korek' => $korek[7],
                's_namakorek' => $request->s_namakorek,
            ];
            Rekening::create($attr);

            return response()->json(['success' => 'Data berhasil di tambahkan']);
        }

        return response()->json(['errors' => $validator->errors()]);
    }

    public function detile(Rekening $rekening)
    {
        $data = $rekening->toArray();
        $data['korek'] = $data['s_tipekorek'] . '.' . $data['s_kelompokkorek'] . '.' . $data['s_jeniskorek'] . '.' .  $data['s_objekkorek'] . '.' . $data['s_rinciankorek'] . '.' . $data['s_sub1korek'];

        return response()->json($data, 200);
    }

    public function destroy($id)
    {
        try {
            Rekening::where('id', $id)->delete();
        } catch (\Throwable $th) {
            return response()->json(['errors' => $th]);
        }

        return response()->json(['success' => 'Data berhasil Dihapus!']);
    }

    public function datagrid(Request $request)
    {
        $data = Rekening::with('perizinan:id,s_namaperizinan');
        // $data = $data->selectRaw('(((((((((s_tipekorek)::text) || '.'::text || (s_kelompokkorek)::text) || '.'::text) || (s_jeniskorek)::text) || '.'::text) || (s_objekkorek)::text) || '.'::text) || (s_rinciankorek)::text) AS korek');

        $response = $data->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $i => $v) {
            $korek = $v['s_tipekorek'] . '.' . $v['s_kelompokkorek'] . '.' . $v['s_jeniskorek'] . '.' .  $v['s_objekkorek'] . '.' . $v['s_rinciankorek'] . '.' . $v['s_sub1korek'];

            $dataArr[] = [
                'korek' => $korek,
                'namarekening' => $v['s_namakorek'],
                'jenisperizinan' => $v->perizinan['s_namaperizinan'],
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'javascript:showEditDialog(' . $v['id'] . ')',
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
