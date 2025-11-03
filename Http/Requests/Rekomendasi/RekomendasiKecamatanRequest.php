<?php

namespace App\Http\Requests\Rekomendasi;

use Illuminate\Foundation\Http\FormRequest;

class RekomendasiKecamatanRequest extends FormRequest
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
            't_norekomendasi' => 'required',
            't_keterangan_rekomendasi' => 'required',
            't_surat_rekomendasi' => 'mimes:jpeg,jpg,png,pdf|max:1024',
            'status' => 'required'
        ];
    }
}
