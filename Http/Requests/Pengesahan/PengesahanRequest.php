<?php

namespace App\Http\Requests\Pengesahan;

use Illuminate\Foundation\Http\FormRequest;

class PengesahanRequest extends FormRequest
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
            't_passphrase' => 'nullable'
        ];
    }

    public function messages()
    {
        return [
            't_passphrase.required' => 'Passphrase Tidak boleh kosong.'
        ];
    }
}
