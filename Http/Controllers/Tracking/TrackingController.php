<?php

namespace App\Http\Controllers\Tracking;

use App\Http\Controllers\Controller;
use App\Models\Permohonan\Permohonan;
use App\Models\View\TrackingView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TrackingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('tracking.index');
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
                    $response = [
                        "status" => 200,
                        "message" => 'Success',
                        "data" => $permohonan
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
}
