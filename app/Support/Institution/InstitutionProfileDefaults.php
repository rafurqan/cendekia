<?php

namespace App\Support\Institution;

use App\Models\StaffInstitution;

class InstitutionProfileDefaults
{
    /**
     * @return array<string, mixed>
     */
    public static function make(StaffInstitution $institution): array
    {
        return [
            'short_name' => $institution->name,
            'education_stage' => self::educationStage($institution),
            'tagline' => 'Profil umum instansi belum diisi.',
            'hero_title' => $institution->name,
            'hero_description' => 'Informasi umum instansi ini dapat dilengkapi dari halaman pengaturan profil instansi.',
            'overview' => 'Profil umum instansi belum diisi. Lengkapi deskripsi lembaga, keunggulan, dan informasi pimpinan agar tampil rapi pada portal yayasan.',
            'vision' => null,
            'mission_items' => [],
            'principal_name' => null,
            'principal_title' => 'Kepala Sekolah',
            'accreditation' => null,
            'address' => null,
            'phone' => null,
            'email' => null,
            'whatsapp_phone' => null,
            'website_url' => null,
            'maps_url' => null,
            'program_highlights' => [],
            'facility_items' => [],
            'achievement_items' => [],
            'gallery_paths' => [],
            'logo_path' => null,
        ];
    }

    protected static function educationStage(StaffInstitution $institution): string
    {
        $name = strtolower($institution->name);

        return match (true) {
            str_contains($name, 'sd') => 'SD',
            str_contains($name, 'smp') => 'SMP',
            str_contains($name, 'sma') => 'SMA',
            default => 'Instansi Pendidikan',
        };
    }
}
