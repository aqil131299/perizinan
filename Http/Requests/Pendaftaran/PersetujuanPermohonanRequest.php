<?php

namespace App\Http\Requests\Pendaftaran;

use Illuminate\Foundation\Http\FormRequest;

class PersetujuanPermohonanRequest extends FormRequest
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
            't_persetujuan' => 'required'
        ];
    }

    public function messages()
    {
        return [
            't_persetujuan.required' => 'Silahkan Checklist Persetujuan Diatas!'
        ];
    }
}
