<?php

namespace App\Http\Requests\Kesantrian;

use Illuminate\Foundation\Http\FormRequest;

class StoreTtdWaliKamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->allows('admkes') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wali kamar wajib diisi.',
            'nama.max' => 'Nama wali kamar paling panjang 100 karakter.',
            'berkas.required' => 'Tanda tangan wajib dipilih.',
            'berkas.mimes' => 'Tanda tangan harus JPG, PNG, atau WebP.',
            'berkas.max' => 'Tanda tangan paling besar 2 MB.',
        ];
    }
}
