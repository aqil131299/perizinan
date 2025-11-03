<?php

namespace App\Http\Controllers\Kswpd;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dropdown\Golongan;
use Carbon\Carbon;
use App\Helpers\MenuHelper;
use App\Http\Traits\KswpdApiTrait;
use App\Models\Setting\Pemda;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use MPDF;

class KswpdController extends Controller
{

    use KswpdApiTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('kswpd.index', [
            'ar_golongan' => Golongan::orderBy('id', 'ASC')->get()
        ]);
    }

    public function cariData(Request $request)
    {
        try {

            if ($request->t_jenisgolongan == 1) {
                $rules = [
                    't_jenisgolongan' => 'required',
                    't_nik' => 'required'
                ];
            } else {
                $rules = [
                    't_jenisgolongan' => 'required',
                ];
            }

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                $arr = [
                    "status" => 400,
                    "message" => $validator->errors()->first()
                ];
            } else {
                $arr = $this->getApiResponse($request);
            }
        } catch (\Exception $ex) {
            $arr = [
                "status" => 500,
                "message" => $ex->getMessage()
            ];
        }

        return response()->json($arr);
    }

    public function cetakKswpd(Request $request)
    {
        if ($request->t_nik) {
            $generate_qr = $request->t_nik;
            $identitas = '<h5>- NIK : ' . $request->t_nik . ' <br /> - NPWPD : ' . $request->t_npwpd . '</h5>';
        } else {
            $generate_qr = $request->t_nib . '/' . $request->t_npwp;
            $identitas = '<h5>- NIB : ' . $request->t_nib . ' <br> - NPWP : ' . $request->t_npwp . ' <br /> - NPWPD : ' . $request->t_npwpd . '</h5>';
        }

        $qrcode = QrCode::size(120)->generate($generate_qr);
        $config = [
            'title' => 'KSWPD',
            'format' => 'A4'
        ];

        $pdf = MPDF::loadView('kswpd.exports.cetakkswpd', [
            'data' => $this->getApiResponse($request),
            'qrcode' => $qrcode,
            'pemda' => Pemda::first(),
            'identitas' => $identitas
        ], [], $config);

        return $pdf->stream();
    }
}
