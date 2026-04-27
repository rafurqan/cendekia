<?php

namespace App\Support\Foundation;

class FoundationProfileDefaults
{
    public const KEY = 'default';

    /**
     * @return array<string, mixed>
     */
    public static function make(): array
    {
        return [
            'name' => 'Yayasan Cendekia',
            'short_name' => 'Cendekia',
            'established_year' => null,
            'tagline' => 'Pendidikan dasar hingga menengah dalam satu ekosistem yayasan.',
            'hero_title' => 'Yayasan pendidikan dengan beberapa instansi dalam satu naungan.',
            'hero_description' => 'Kelola informasi yayasan, lihat unit pendidikan yang aktif, lalu masuk ke website PPDB masing-masing instansi dari satu halaman utama.',
            'about' => 'Yayasan Cendekia menaungi beberapa instansi pendidikan agar orang tua, calon siswa, dan masyarakat dapat mengenali struktur sekolah, layanan utama, serta jalur PPDB yang tersedia dari satu pintu informasi.',
            'vision' => 'Menjadi yayasan pendidikan yang tertata, terbuka, dan memudahkan keluarga memilih jenjang pendidikan terbaik.',
            'mission_items' => [
                'Menyediakan informasi yayasan dan unit pendidikan secara terpusat.',
                'Mengarahkan calon siswa ke jalur PPDB instansi yang tepat.',
                'Menjaga identitas yayasan dan instansi tetap rapi, konsisten, dan mudah diperbarui.',
            ],
            'chairperson_name' => null,
            'chairperson_title' => 'Ketua Yayasan',
            'address' => 'Alamat yayasan belum diisi.',
            'phone' => null,
            'email' => null,
            'whatsapp_phone' => null,
            'website_url' => null,
            'office_hours' => null,
            'maps_url' => null,
            'instagram_url' => null,
            'facebook_url' => null,
            'youtube_url' => null,
            'logo_path' => null,
        ];
    }
}
