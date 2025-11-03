<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class JenisObjekRequest extends FormRequest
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
            // 's_idperizinan' => 'required',
            's_field_name' => 'required',
            's_tahap_permohonan' => 'required',
            's_label' => 'required',
            's_input_type' => 'required',
            's_is_active' => 'required'
        ];
    }
}
