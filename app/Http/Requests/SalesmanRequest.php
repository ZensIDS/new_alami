<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Salesman;
use Illuminate\Validation\Rule;

class SalesmanRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function messages()
    {
        return [
            'type.required' => 'Jenis sales (Motoris / Canvas) wajib dipilih.',
            'type.in' => 'Jenis sales tidak valid.',
            'outlet_id.required' => 'Cabang wajib dipilih.',
            'outlet_id.exists' => 'Cabang tidak valid.',
        ];
    }

    public function rules()
    {
        $salesman = $this->route('salesman');
        $userId = $salesman?->user_id;

        return [
            'name' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'no_telp' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'no_telp')->ignore($userId),
            ],
            // Kode dibuat otomatis (SingkatanArea_001), tidak diinput manual.
            'type' => ['required', Rule::in(array_keys(Salesman::TYPE_OPTIONS))],
            'outlet_id' => [
                'required',
                Rule::exists('outlets', 'id')->where('jenis_outlet', 'branch')->whereNull('deleted_at'),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => [$salesman ? 'nullable' : 'required', 'string', 'min:6', 'same:confirm-password'],
        ];
    }
}
