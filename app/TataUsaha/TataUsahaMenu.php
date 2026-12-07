<?php

namespace App\TataUsaha;

class TataUsahaMenu
{
    /**
     * @return array<string, array<int, array{slug: string, label: string, summary: string}>>
     */
    public static function groups(): array
    {
        return [
            'Master' => [
                [
                    'slug' => 'master-siswa',
                    'label' => 'Master Siswa',
                    'summary' => 'Tarik data induk siswa dari sistem sumber, lalu lengkapi data tambahan tanpa menambah baris scctcust manual.',
                ],
            ],
        ];
    }

    /**
     * @return array{slug: string, label: string, summary: string, group: string}|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::groups() as $group => $items) {
            foreach ($items as $item) {
                if ($item['slug'] === $slug) {
                    return $item + ['group' => $group];
                }
            }
        }

        return null;
    }
}
