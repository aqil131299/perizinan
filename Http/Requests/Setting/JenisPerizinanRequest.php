<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class JenisPerizinanRequest extends FormRequest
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
        if($this->input('s_rekomendasi') == 1){
            return [
                's_nourut' => ['required'],
                's_jenisizin' => ['required'],
                's_namaperizinan' => ['required', 'string', 'max:255'],
                's_namasingkatperizinan' => ['required', 'string', 'max:25'],
                's_masaberlaku' => ['required'],
                's_waktupengerjaan' => ['required'],
                's_biayaretribusi' => ['required'],
                's_status' => ['required'],
                's_rekomendasi' => ['required'],
                's_idopd' => ['required'],
                's_rekomendasi_kecamatan' => ['required'],
                's_rekomendasi_desa' => ['required']
            ];
        }else{
            return [
                's_nourut' => ['required'],
                's_jenisizin' => ['required'],
                's_namaperizinan' => ['required', 'string', 'max:255'],
                's_namasingkatperizinan' => ['required', 'string', 'max:25'],
                's_masaberlaku' => ['required'],
                's_waktupengerjaan' => ['required'],
                's_biayaretribusi' => ['required'],
                's_status' => ['required'],
                's_rekomendasi' => ['required'],
                's_rekomendasi_kecamatan' => ['required'],
                's_rekomendasi_desa' => ['required']
            ];
        }
    }
}
