<?php

namespace App\Http\Requests\TataUsaha;

use Illuminate\Foundation\Http\FormRequest;

class StoreSiswaAtributRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->allows('admtu') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:80'],
            'jenis' => ['nullable', 'in:teks,file,foto'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama data tambahan wajib diisi.',
            'nama.max' => 'Nama data tambahan paling panjang 80 karakter.',
            'jenis.in' => 'Bentuk data tambahan harus teks atau file.',
        ];
    }
}
