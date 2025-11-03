<?php

namespace App\Http\Requests\Pendaftaran;

use App\Models\Setting\JenisObjek;
use Illuminate\Foundation\Http\FormRequest;

class PemohonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        // $jenisObjek = JenisObjek::where('s_idperizinan', $this->input('t_golonganpemohon'))->get();

        if($this->input('t_golonganpemohon') == 1){

            return [
                't_golonganpemohon' => ['required'],
                't_nik' => ['required'],
                't_npwp' => ['nullable'],
                't_npwpd' => ['nullable'],
                't_nama_pemohon' => ['required'],
                't_jalan_pemohon' => ['required'],
                't_rt_pemohon' => ['required'],
                't_rw_pemohon' => ['required'],
                't_kelurahan_pemohon' => ['required'],
                't_kecamatan_pemohon' => ['required'],
                't_kabupaten_pemohon' => ['required'],
                't_propinsi_pemohon' => ['required'],
                't_kodepos_pemohon' => ['required'],
                't_email_pemohon' => ['required', 'email'],
                't_nohp_pemohon' => ['required'],
            ];

        }else{
            return [
                't_golonganpemohon' => ['required'],
                't_nib' => ['required'],
                't_npwp' => ['required'],
                't_npwpd' => ['nullable'],
                't_nama_pemohon' => ['required'],
                't_jalan_pemohon' => ['required'],
                't_rt_pemohon' => ['required'],
                't_rw_pemohon' => ['required'],
                't_kelurahan_pemohon' => ['required'],
                't_kecamatan_pemohon' => ['required'],
                't_kabupaten_pemohon' => ['required'],
                't_propinsi_pemohon' => ['required'],
                't_kodepos_pemohon' => ['required'],
                't_email_pemohon' => ['required', 'email'],
                't_jabatan_pic' => ['required'],
                't_nik_pic' => ['required'],
                't_nama_pic' => ['required'],
                't_jalan_pic' => ['required'],
                't_rt_pic' => ['required'],
                't_rw_pic' => ['required'],
                't_kelurahan_pic' => ['required'],
                't_kecamatan_pic' => ['required'],
                't_kabupaten_pic' => ['required'],
                't_propinsi_pic' => ['required'],
                't_kodepos_pic' => ['required'],
                't_email_pic' => ['required', 'email'],
                't_nohp_pic' => ['required'],
            ];
        }

    }
}
