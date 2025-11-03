<?php

namespace App\Http\Requests\Validasi;

use Illuminate\Foundation\Http\FormRequest;

class ValidasiTeknisRequest extends FormRequest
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
        return [
            't_tglsk' => 'required|date',
            't_nomorsk' => 'required',
            't_keterangan_validasi' => 'required',
            't_skvalidasi_teknis' => 'mimes:jpeg,jpg,png,pdf|max:2048',
            't_bapvalidasi_teknis' => 'mimes:jpeg,jpg,png,pdf|max:2048',
            'status' => 'required'
        ];
    }
}
