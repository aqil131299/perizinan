<?php

namespace App\Http\Traits;

use Illuminate\Support\Facades\Log;

trait DukcapilApi
{
    public function cekData($data)
    {
        $bodyRequest = [
            "USER_ID" => "270920230917396310522230700067724",
            "PASSWORD" => "AKJW739",
            "IP_USER" => "10.63.10.250",
            "TRESHOLD" => "70",
            "NIK" => $data['nikPemohon'],
            "NO_KK" => "",
            "NAMA_LGKP" => $data['namaPemohon'],
            "TMPT_LAHIR" => "",
            "TGL_LAHIR" => "",
            "JENIS_KLMN" => "",
            "JENIS_PKRJN" => "",
            "STATUS_KAWIN" => "",
            "NO_PROP" => "",
            "PROP_NAME" => $data['provinsiPemohon'],
            "NO_KAB" => "",
            "KAB_NAME" => $data['kabkotaPemohon'],
            "NO_KEC" => "",
            "KEC_NAME" => $data['kecamatanPemohon'],
            "NO_KEL" => "",
            "KEL_NAME" => $data['kelurahanPemohon'],
            "ALAMAT" => $data['jalanPemohon'],
            "NO_RT" => $data['rtPemohon'],
            "NO_RW" => $data['rwPemohon']
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://172.16.160.177:8000/dukcapil/get_json/631052223070006/CALL_VERIFY_BY_ELEMEN',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($bodyRequest),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            Log::error("cURL Error: {$error_msg}, HTTP Code: {$http_code}");
        } else {
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            Log::info("HTTP Code: {$http_code}, Response: {$response}");
        }

        curl_close($curl);
        // $response = '{"content":[{"NO_KK":"Tidak Sesuai","NAMA_LGKP":"Sesuai (100)","TMPT_LHR":"Tidak Sesuai (0)","TGL_LHR":"Tidak Sesuai","PROP_NAME":"Tidak Sesuai","KAB_NAME":"Tidak Sesuai","KEC_NAME":"Tidak Sesuai","KEL_NAME":"Tidak Sesuai","NO_RT":"Tidak Sesuai","NO_RW":"Tidak Sesuai","ALAMAT":"Tidak Sesuai (0)","STATUS_KAWIN":"Tidak Sesuai","JENIS_PKRJN":"Tidak Sesuai","JENIS_KLMIN":"Tidak Sesuai","NO_PROP":"Tidak Sesuai","NO_KAB":"Tidak Sesuai","NO_KEC":"Tidak Sesuai","NO_KEL":"Tidak Sesuai","NIK":"Sesuai"}],"lastPage":true,"numberOfElements":1,"sort":null,"totalElements":1,"firstPage":true,"number":0,"size":1}';

        return json_decode($response, true);
    }
}
