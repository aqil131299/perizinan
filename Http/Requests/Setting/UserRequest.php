<?php

namespace App\Http\Requests\Setting;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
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

        if ($this->input('s_idrole') == 4 || $this->input('s_idrole') == 6) {
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                's_idrole' => ['required'],
                's_idpejabat' => ['required'],
            ];
        } elseif ($this->input('s_idrole') == 7) {
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                's_idrole' => ['required'],
                's_idopd' => ['required'],
            ];
        } elseif ($this->input('s_idrole') == 9) {
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                's_idrole' => ['required'],
                's_idkecamatan' => ['required'],
            ];
        } elseif ($this->input('s_idrole') == 10) {
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                's_idrole' => ['required'],
                's_idkecamatan' => ['required'],
                's_idkelurahan' => ['required'],
            ];
        } else {
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                's_idrole' => ['required'],
            ];
        }
        $rules['password'] = ['nullable', 'min:8'];

        if (!in_array($this->method(), ['PUT', 'PATCH'])) {
            $rules['username'] = ['required', 'string', 'unique:users,username', 'max:255'];
            $rules['password'] = ['required', 'string', 'min:8'];
            $rules['email'] = ['required', 'string', 'email', 'unique:users,email', 'max:255'];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'name.required' => 'Kolom harus diisi.',
            'username.required' => 'Kolom harus diisi.',
            'username.unique' => 'Username ini sudah digunakan',
            'email.required' => 'Kolom harus diisi.',
            'email.unique' => 'Email ini sudah terdaftar',
            'password.required' => 'Kolom harus diisi.',
            's_idrole.required' => 'Kolom harus diisi.',
            's_idopd.required' => 'Kolom harus diisi.'
        ];
    }
}
