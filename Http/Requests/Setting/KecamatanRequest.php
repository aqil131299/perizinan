<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class KecamatanRequest extends FormRequest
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
            "s_kode_kecamatan" => 'required|digits:7|unique:App\Models\Setting\Kecamatan,s_kode_kecamatan',
            "s_nama_kecamatan" => 'required',
            // "s_latitude" => 'required',
            // "s_longitude" => 'required'
        ];
    }
}
