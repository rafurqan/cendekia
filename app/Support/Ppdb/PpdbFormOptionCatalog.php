<?php

namespace App\Support\Ppdb;

class PpdbFormOptionCatalog
{
    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function nationalities(): array
    {
        return self::options([
            'wni' => 'Warga Negara Indonesia',
            'wna' => 'Warga Negara Asing',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function religions(): array
    {
        return self::options([
            'islam' => 'Islam',
            'kristen' => 'Kristen Protestan',
            'katolik' => 'Katolik',
            'hindu' => 'Hindu',
            'buddha' => 'Buddha',
            'konghucu' => 'Konghucu',
            'kepercayaan' => 'Kepercayaan',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function parentStatuses(): array
    {
        return self::options([
            'lengkap' => 'Lengkap',
            'yatim' => 'Yatim',
            'piatu' => 'Piatu',
            'yatim-piatu' => 'Yatim Piatu',
            'wali' => 'Wali',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function livingStatuses(): array
    {
        return self::options([
            'orang-tua' => 'Bersama Orang Tua',
            'wali' => 'Bersama Wali',
            'saudara' => 'Bersama Saudara',
            'asrama' => 'Asrama',
            'kos' => 'Kos',
            'lainnya' => 'Lainnya',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function transportationModes(): array
    {
        return self::options([
            'jalan-kaki' => 'Jalan Kaki',
            'sepeda' => 'Sepeda',
            'sepeda-motor' => 'Sepeda Motor',
            'mobil-pribadi' => 'Mobil Pribadi',
            'antar-jemput' => 'Antar Jemput',
            'angkutan-umum' => 'Angkutan Umum',
            'ojek-online' => 'Ojek Online',
            'lainnya' => 'Lainnya',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function bloodTypes(): array
    {
        return self::options([
            'a' => 'A',
            'b' => 'B',
            'ab' => 'AB',
            'o' => 'O',
            'tidak-tahu' => 'Tidak Tahu',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function disabilities(): array
    {
        return self::options([
            'tidak-ada' => 'Tidak Ada',
            'netra' => 'Netra',
            'rungu' => 'Rungu',
            'wicara' => 'Wicara',
            'daksa' => 'Daksa',
            'grahita' => 'Grahita',
            'laras' => 'Laras',
            'autisme' => 'Autisme',
            'kesulitan-belajar' => 'Kesulitan Belajar',
            'lainnya' => 'Lainnya',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function colorBlindStatuses(): array
    {
        return self::options([
            'normal' => 'Normal',
            'parsial' => 'Buta Warna Parsial',
            'total' => 'Buta Warna Total',
            'belum-tes' => 'Belum Tes',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function parentMaritalStatuses(): array
    {
        return self::options([
            'menikah' => 'Menikah',
            'cerai-hidup' => 'Cerai Hidup',
            'cerai-mati' => 'Cerai Mati',
            'tidak-diketahui' => 'Tidak Diketahui',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function dailyLanguages(): array
    {
        return self::options([
            'indonesia' => 'Bahasa Indonesia',
            'sunda' => 'Bahasa Sunda',
            'jawa' => 'Bahasa Jawa',
            'madura' => 'Bahasa Madura',
            'arab' => 'Bahasa Arab',
            'inggris' => 'Bahasa Inggris',
            'lainnya' => 'Lainnya',
        ]);
    }

    /**
     * @param  array<string, string>  $items
     * @return array<int, array{value: string, label: string}>
     */
    protected static function options(array $items): array
    {
        return collect($items)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }
}
