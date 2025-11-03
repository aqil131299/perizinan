<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class DasarHukumRequest extends FormRequest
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
            's_tahun' => 'required',
            's_idperizinan' => 'required',
            's_keterangan' => 'required',
            's_dir_file' => 'mimes:jpeg,jpg,png,pdf,doc,docs|max:1024',
            's_status' => 'required'
        ];
    }
}
