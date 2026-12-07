<?php

namespace App\Http\Requests\TataUsaha;

use Illuminate\Foundation\Http\FormRequest;

class StoreSiswaNilaiRequest extends FormRequest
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
            'nilai' => ['nullable', 'array'],
            'nilai.*' => ['nullable', 'string', 'max:100'],
            'berkas' => ['nullable', 'array'],
            'berkas.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nilai.array' => 'Data tambahan tidak dikenali.',
            'nilai.*.max' => 'Isi data tambahan paling panjang 100 karakter.',
            'berkas.*.file' => 'Berkas tidak dikenali.',
            'berkas.*.mimes' => 'Berkas harus JPG, PNG, WebP, GIF, PDF, Word, Excel, atau teks.',
            'berkas.*.max' => 'Berkas paling besar 5 MB.',
        ];
    }
}
