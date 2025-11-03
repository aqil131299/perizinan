<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class PersyaratanRequest extends FormRequest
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
            's_order' => ['required'],
            's_idperizinan' => ['required'],
            's_idjenispermohonan' => ['required'],
            's_namapersyaratan' => ['required', 'string', 'max:255'],
            's_is_aktip' => ['required'],
            's_is_wajib' => ['required']
        ];
    }
}
