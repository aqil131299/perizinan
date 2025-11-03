<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class KelurahanRequest extends FormRequest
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
            's_kecamatanid' => 'required',
            's_kode_kelurahan' => 'required|digits:10|unique:App\Models\Setting\Kelurahan,s_kode_kelurahan',
            's_nama_kelurahan' => 'required',
            // 's_latitude' => 'required',
            // 's_longitude' => 'required',
        ];
    }
}
