<?php

namespace Database\Seeders;

use App\Enums\AdministrationStatus;
use App\Models\AdministrationInvoice;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\DonationProgram;
use App\Models\GuestBook;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StaffInstitution;
use App\Models\WhatsappMessage;
use Illuminate\Database\Seeder;

class AdministrationModuleSeeder extends Seeder
{
    public function run(): void
    {
        $institution = StaffInstitution::query()->orderBy('sort_order')->first();

        if (! $institution) {
            return;
        }

        $categories = [
            ['code' => 'office', 'name' => 'Peralatan Kantor', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'it', 'name' => 'Perangkat IT', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'facility', 'name' => 'Sarana Umum', 'sort_order' => 30, 'is_active' => true],
        ];

        foreach ($categories as $category) {
            InventoryCategory::query()->updateOrCreate(['code' => $category['code']], $category);
        }

        $laptop = InventoryItem::query()->firstOrCreate(
            ['barcode' => 'INV-LAPTOP-001'],
            ['institution_id' => $institution->id, 'category_id' => InventoryCategory::query()->where('code', 'it')->value('id'), 'name' => 'Laptop Operator', 'location' => 'Ruang Tata Usaha', 'unit_price' => 8500000, 'stock' => 3, 'condition' => 'good', 'status' => 'active']
        );

        InventoryMovement::query()->firstOrCreate(
            ['inventory_item_id' => $laptop->id, 'movement_date' => now()->toDateString(), 'type' => 'in', 'quantity' => 3],
            ['notes' => 'Stok awal inventaris']
        );

        AnnouncementTemplate::query()->firstOrCreate(
            ['name' => 'Pengumuman Umum'],
            ['channel' => 'web', 'subject' => 'Pengumuman', 'body' => 'Isi pengumuman umum untuk warga sekolah.', 'is_active' => true]
        );

        Announcement::query()->firstOrCreate(
            ['title' => 'Rapat Administrasi Mingguan'],
            ['institution_id' => $institution->id, 'body' => 'Rapat administrasi mingguan dilaksanakan setiap Senin pukul 08.00 WIB.', 'status' => AdministrationStatus::Published->value, 'priority' => 'normal', 'recipient_type' => 'staff', 'published_at' => now()]
        );

        DonationProgram::query()->firstOrCreate(
            ['title' => 'Pengadaan Buku Perpustakaan'],
            ['institution_id' => $institution->id, 'description' => 'Program penggalangan donasi buku dan dana perpustakaan.', 'target_amount' => 10000000, 'collected_amount' => 2500000, 'start_date' => now()->startOfMonth(), 'end_date' => now()->addMonth(), 'status' => AdministrationStatus::Active->value, 'nominal_options' => [50000, 100000, 250000]]
        );

        WhatsappMessage::query()->firstOrCreate(
            ['recipient_phone' => '6281234567890', 'message' => 'Pengingat pembayaran administrasi bulan ini.'],
            ['recipient_name' => 'Orang Tua Siswa', 'status' => AdministrationStatus::Draft->value]
        );

        GuestBook::query()->firstOrCreate(
            ['pic_name' => 'Tamu Yayasan', 'visit_date' => now()->toDateString(), 'purpose' => 'Koordinasi program sekolah'],
            ['institution_id' => $institution->id, 'phone' => '081234567890', 'institution_origin' => 'Mitra Pendidikan', 'guest_count' => 2, 'status' => AdministrationStatus::Open->value]
        );

        AdministrationInvoice::query()->firstOrCreate(
            ['invoice_number' => 'ADM-INV-SEED-001'],
            ['institution_id' => $institution->id, 'title' => 'Tagihan SPP April 2026', 'description' => 'Tagihan bulanan siswa.', 'amount' => 500000, 'paid_amount' => 0, 'issued_date' => now()->startOfMonth(), 'due_date' => now()->startOfMonth()->addDays(10), 'status' => AdministrationStatus::Overdue->value]
        );
    }
}
