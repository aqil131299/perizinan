<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class PejabatRequest extends FormRequest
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
            's_namapejabat' => ['required', 'string', 'max:100'],
            's_jabatanpejabat' => ['required', 'string', 'max:100'],
            's_pangkatpejabat' => ['required', 'string', 'max:100'],
            's_nippejabat' => ['required', 'string', 'max:25'],
            's_nip' => ['nullable', 'max:16'],
            's_ttd' => ['required'],
            's_active' => ['required']
        ];
    }
}
