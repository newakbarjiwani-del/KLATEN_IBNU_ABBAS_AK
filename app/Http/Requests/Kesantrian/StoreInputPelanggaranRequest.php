<?php

namespace App\Http\Requests\Kesantrian;

use App\Models\ReferensiPelanggaran;
use App\Models\Santri;
use App\Models\TahunAkademik;
use App\Services\KlatenApi;
use App\Services\KlatenApiException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInputPelanggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->allows('admkes') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('keterangan');
        $teks = trim((string) $this->input('nocust'));
        $nis = KlatenApi::aktif()
            ? $this->nisLewatApi($teks)
            : (Santri::nisDariTeks($teks) ?? $teks);

        $this->merge([
            'nocust' => $nis,
            'keterangan' => is_string($note) ? trim($note) : $note,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', 'in:pelanggaran,remisi'],
            'thn_aka' => ['required', 'string', 'max:30'],
            'tgl_kejadian' => ['required', 'date'],
            'nocust' => ['required', 'string', 'max:70'],
            'id_langgar' => ['exclude_if:jenis,remisi', 'required', 'integer'],
            'skor' => ['exclude_if:jenis,pelanggaran', 'required', 'integer', 'between:0,32767'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis wajib dipilih.',
            'jenis.in' => 'Jenis harus Pelanggaran atau Remisi.',
            'thn_aka.required' => 'Tahun akademik wajib dipilih.',
            'tgl_kejadian.required' => 'Tanggal wajib diisi.',
            'tgl_kejadian.date' => 'Tanggal tidak valid.',
            'nocust.required' => 'NIS atau nama wajib diisi.',
            'nocust.max' => 'NIS atau nama terlalu panjang.',
            'id_langgar.required' => 'Pelanggaran wajib dipilih.',
            'skor.required' => 'Skor remisi wajib diisi.',
            'skor.integer' => 'Skor harus berupa angka.',
            'skor.between' => 'Skor harus antara 0 dan 32767.',
            'keterangan.max' => 'Keterangan terlalu panjang.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (KlatenApi::aktif()) {
                return;
            }

            $tahun = $this->input('thn_aka');
            $nis = $this->input('nocust');
            $id = $this->input('id_langgar');
            $jenis = $this->input('jenis');

            if (is_string($tahun) && $tahun !== '' && ! TahunAkademik::query()->where('thn_aka', $tahun)->exists()) {
                $validator->errors()->add('thn_aka', 'Tahun akademik tidak ada di master.');
            }

            if (is_string($nis) && $nis !== '' && ! Santri::query()->where('NOCUST', $nis)->exists()) {
                $validator->errors()->add('nocust', 'Siswa tidak ditemukan. Ketik NIS atau nama, lalu pilih dari daftar.');
            }

            if ($jenis === 'pelanggaran' && is_numeric($id) && ! ReferensiPelanggaran::query()->whereKey((int) $id)->exists()) {
                $validator->errors()->add('id_langgar', 'Pelanggaran tidak ada di master.');
            }
        });
    }

    private function nisLewatApi(string $teks): string
    {
        if ($teks === '') {
            return $teks;
        }

        try {
            $hasil = app(KlatenApi::class)->get('kesantrian/santri', ['q' => mb_substr($teks, 0, 70)]);
        } catch (KlatenApiException) {
            return $teks;
        }

        $baris = is_array($hasil['data'] ?? null) ? $hasil['data'] : [];
        $nama = [];

        foreach ($baris as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (trim((string) ($item['NOCUST'] ?? '')) === $teks) {
                return $teks;
            }

            if (trim((string) ($item['NMCUST'] ?? '')) === $teks) {
                $nama[] = trim((string) $item['NOCUST']);
            }
        }

        $nama = array_values(array_unique($nama));

        return count($nama) === 1 ? $nama[0] : $teks;
    }

    public function note(): ?string
    {
        $note = $this->validated('keterangan');

        if (! is_string($note) || trim($note) === '') {
            return null;
        }

        return trim($note);
    }
}
