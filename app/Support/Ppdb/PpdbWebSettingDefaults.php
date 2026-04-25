<?php

namespace App\Support\Ppdb;

use App\Models\AcademicYear;
use App\Models\StaffInstitution;
use Illuminate\Support\Str;

class PpdbWebSettingDefaults
{
    /**
     * @return array<string, mixed>
     */
    public static function make(StaffInstitution $institution, ?AcademicYear $academicYear = null): array
    {
        return [
            'academic_year_id' => $academicYear?->id,
            'site_title' => 'Sistem Penerimaan Siswa Baru '.$institution->name,
            'school_phone' => '',
            'school_address' => '',
            'school_email' => '',
            'registration_contact_name' => '',
            'registration_contact_phone' => '',
            'ppdb_status' => 'inactive',
            'sort_order' => 1,
            'website_url' => null,
            'logo_path' => null,
            'homepage_use_template' => true,
            'homepage_steps' => self::homepageSteps(),
            'schedule_items' => self::scheduleItems(),
            'custom_statuses' => self::customStatuses(),
            'standard_form_sections' => self::standardFormSections(),
            'custom_form_sections' => self::customFormFields(),
            'special_programs' => self::specialPrograms(),
            'requirement_sections' => self::contentSection(),
            'information_sections' => self::contentSection(),
            're_registration_steps' => self::reRegistrationFees(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function homepageSteps(): array
    {
        return [
            self::homepageStep('pendaftaran', 1, 'Pendaftaran', 'Isi formulir pendaftaran di laman web ini dengan data lengkap dan akurat.', 'clipboard'),
            self::homepageStep('pembayaran', 2, 'Pembayaran', 'Jika ada biaya pendaftaran, lakukan pembayaran melalui kanal yang sudah disiapkan lembaga.', 'wallet'),
            self::homepageStep('proses-seleksi', 3, 'Proses Seleksi', 'Lembaga akan melakukan proses seleksi dan pembaruan status bisa dipantau secara berkala.', 'search'),
            self::homepageStep('pengumuman', 4, 'Pengumuman', 'Hasil penerimaan peserta didik baru dapat dicek secara online menggunakan nomor pendaftaran.', 'megaphone'),
            self::homepageStep('daftar-ulang', 5, 'Daftar Ulang', 'Peserta yang dinyatakan diterima wajib menyelesaikan proses daftar ulang sesuai instruksi lembaga.', 'badge'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function scheduleItems(): array
    {
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function customStatuses(): array
    {
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function standardFormSections(): array
    {
        return [
            [
                'id' => 'form-data-pendidikan',
                'title' => 'Formulir Data Pendidikan',
                'description' => 'Konfigurasi data pendidikan dan jalur awal yang muncul pada formulir pendaftaran.',
                'fields' => [
                    self::field('jurusan', 'Jurusan', true, false),
                    self::field('jalur-penerimaan', 'Jalur Penerimaan', false, false),
                    self::field('sistem-pendidikan', 'Sistem Pendidikan', false, false),
                ],
            ],
            [
                'id' => 'form-data-diri',
                'title' => 'Formulir Data Diri Calon Siswa',
                'description' => 'Data dasar identitas, kondisi keluarga, dan informasi tambahan calon siswa.',
                'fields' => [
                    self::field('email', 'Email', true, true),
                    self::field('nik-kia', 'NIK/KIA', true, false),
                    self::field('nisn', 'NISN', false, false),
                    self::field('npsn', 'NPSN', false, false),
                    self::field('asal-sekolah', 'Asal Sekolah', false, false),
                    self::field('masa-belajar-sebelumnya', 'Masa belajar pendidikan sebelumnya', false, false),
                    self::field('tanggal-nomor-ijazah', 'Tanggal dan Nomor Ijazah', false, false),
                    self::field('kip', 'KIP', false, false),
                    self::field('pas-foto', 'Pas Foto 3x4', false, false),
                    self::field('saudara-sekolah', 'Saudara kandung yang sudah sekolah di sini', false, false),
                    self::field('status-keluarga', 'Status dalam keluarga (anak ke- dari saudara)', true, false),
                    self::field('jumlah-saudara', 'Jumlah saudara (kandung, tiri, angkat)', false, false),
                    self::field('moda-transportasi', 'Moda transportasi', false, false),
                    self::field('jarak-ke-sekolah', 'Jarak menuju sekolah dalam satuan (KM)', false, false),
                    self::field('waktu-tempuh', 'Waktu yang ditempuh untuk datang ke sekolah', false, false),
                    self::field('nama-panggilan', 'Nama panggilan/sapaan', false, false),
                    self::field('kewarganegaraan', 'Kewarganegaraan', false, false),
                    self::field('agama', 'Agama', false, false),
                    self::field('status-orang-tua', 'Status orang tua (yatim, piatu, yatim piatu, lengkap)', false, false),
                    self::field('bahasa-keseharian', 'Bahasa keseharian', false, false),
                    self::field('status-tinggal', 'Status tinggal (bersama orang tua/saudara/asrama/kos)', false, false),
                ],
            ],
            [
                'id' => 'form-kesehatan',
                'title' => 'Formulir Data Kesehatan',
                'description' => 'Informasi kesehatan calon siswa yang dapat membantu proses layanan dan penempatan.',
                'fields' => [
                    self::field('riwayat-kesehatan', 'Riwayat Kesehatan', true, false),
                    self::field('disabilitas', 'Disabilitas', true, false),
                    self::field('tinggi-badan', 'Tinggi Badan', true, false),
                    self::field('berat-badan', 'Berat Badan', true, false),
                    self::field('tes-buta-warna', 'Tes buta warna', false, false),
                    self::field('golongan-darah', 'Golongan Darah', false, false),
                ],
            ],
            [
                'id' => 'form-orang-tua',
                'title' => 'Formulir Data Orang Tua',
                'description' => 'Field orang tua atau wali yang akan tampil di formulir standar PPDB.',
                'fields' => [
                    self::field('nama-ayah', 'Nama Ayah', true, false),
                    self::field('nik-ayah', 'NIK Ayah', true, false),
                    self::field('pendidikan-ayah', 'Pendidikan Ayah', true, false),
                    self::field('pekerjaan-ayah', 'Pekerjaan Ayah', true, false),
                    self::field('status-pernikahan-ayah', 'Status Pernikahan Ayah', true, false),
                    self::field('hp-ayah', 'No HP Ayah', true, false),
                    self::field('ttl-ayah', 'Tempat & Tanggal Lahir Ayah', true, false),
                    self::field('agama-ayah', 'Agama Ayah', true, false),
                    self::field('kewarganegaraan-ayah', 'Kewarganegaraan Ayah', true, false),
                    self::field('nama-ibu', 'Nama Ibu', true, false),
                    self::field('nik-ibu', 'NIK Ibu', true, false),
                    self::field('pendidikan-ibu', 'Pendidikan Ibu', true, false),
                    self::field('pekerjaan-ibu', 'Pekerjaan Ibu', true, false),
                    self::field('status-pernikahan-ibu', 'Status Pernikahan Ibu', true, false),
                    self::field('hp-ibu', 'No HP Ibu', true, false),
                    self::field('ttl-ibu', 'Tempat & Tanggal Lahir Ibu', true, false),
                    self::field('agama-ibu', 'Agama Ibu', true, false),
                    self::field('kewarganegaraan-ibu', 'Kewarganegaraan Ibu', true, false),
                    self::field('penghasilan-orang-tua', 'Penghasilan Orang Tua', true, false),
                ],
            ],
            [
                'id' => 'form-dokumen',
                'title' => 'Formulir Data Dokumen/File',
                'description' => 'Dokumen dasar yang dapat diminta pada pendaftaran awal.',
                'fields' => [
                    self::field('kartu-keluarga', 'Kartu Keluarga', false, false),
                    self::field('ijazah-keterangan-lulus', 'Ijazah / Keterangan Lulus', false, false),
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function customFormFields(): array
    {
        return [];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function specialPrograms(): array
    {
        return [
            'admission_paths' => [],
            'education_programs' => [],
            'fee_types' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function contentSection(?string $text = null): array
    {
        if (blank($text)) {
            return [
                'blocks' => [],
            ];
        }

        return [
            'blocks' => [
                self::textBlock($text),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function reRegistrationFees(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function homepageStep(string $id, int $order, string $name, string $description, string $icon): array
    {
        return [
            'id' => $id,
            'order' => $order,
            'name' => $name,
            'description' => $description,
            'illustration_type' => 'none',
            'illustration_path' => null,
            'lottie_url' => null,
            'icon' => $icon,
            'is_visible' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function scheduleItem(
        string $id,
        string $name,
        string $startDate,
        string $endDate,
        int $quotaTotal,
        int $feeAmount,
        ?int $originalFeeAmount,
        int $minimumPayment,
        string $status,
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'quota_type' => 'global',
            'quota_total' => $quotaTotal,
            'path_quotas' => [],
            'fee_scope' => 'all_majors',
            'billing_type_id' => null,
            'billing_type_name' => 'Uang Pendaftaran',
            'billing_status_position' => 'after_registration',
            'fee_amount' => $feeAmount,
            'original_fee_amount' => $originalFeeAmount,
            'minimum_payment' => $minimumPayment,
            'notes' => 'Isikan angka 0 apabila biaya pendaftaran gratis.',
            'major_prices' => [],
            'status' => $status,
            'is_public' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function field(string $key, string $label, bool $isVisible, bool $isRequired): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'is_visible' => $isVisible,
            'is_required' => $isRequired,
            'admission_path' => 'Semua jalur',
        ];
    }

    /**
     * @param  array<int, array{value: string, label: string}>  $options
     * @return array<string, mixed>
     */
    protected static function customField(
        string $label,
        string $category,
        string $inputType,
        bool $isVisible,
        bool $isRequired,
        array $options = [],
    ): array {
        return [
            'id' => (string) Str::uuid(),
            'label' => $label,
            'category' => $category,
            'input_type' => $inputType,
            'is_visible' => $isVisible,
            'is_required' => $isRequired,
            'admission_path' => 'Semua',
            'options' => $options,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function admissionPath(string $name, string $discountType, int $amount): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'discount_type' => $discountType,
            'amount' => $amount,
            'is_active' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function educationProgram(string $name): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'is_active' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function feeType(string $name): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'is_active' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function textBlock(string $content): array
    {
        return [
            'id' => (string) Str::uuid(),
            'type' => 'text',
            'content' => $content,
            'image_path' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function reRegistrationFee(
        ?string $majorId,
        string $majorName,
        string $feeTypeName,
        int $amount,
        string $notes = '',
    ): array {
        return [
            'id' => (string) Str::uuid(),
            'major_id' => $majorId,
            'major_name' => $majorName,
            'fee_type_id' => null,
            'fee_type_name' => $feeTypeName,
            'amount' => $amount,
            'notes' => $notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function customStatus(string $name, int $order, string $createdAt): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'order' => $order,
            'is_active' => true,
            'applicant_total' => 0,
            'created_at' => $createdAt,
        ];
    }
}
