<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\EducationLevel;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\StaffProfile;
use App\Models\StaffType;
use App\Models\User;
use App\Services\UserIdentityService;
use Illuminate\Database\Seeder;

class StaffDummySeeder extends Seeder
{
    public function run(): void
    {
        $references = $this->references();

        $this->seedAdminStaffProfile($references);

        foreach ($this->dummyStaffProfiles($references) as $record) {
            $cardNumber = $record['card_number'] ?? null;
            $cardUid = $record['card_uid'] ?? null;

            unset($record['card_number'], $record['card_uid']);

            $staffProfile = StaffProfile::query()->updateOrCreate(
                ['employee_number' => $record['employee_number']],
                $record,
            );

            $this->syncCard($staffProfile, $cardNumber, $cardUid);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function references(): array
    {
        return [
            'school_institution_id' => StaffInstitution::query()->where('code', 'school')->valueOrFail('id'),
            'boarding_school_institution_id' => StaffInstitution::query()->where('code', 'boarding-school')->valueOrFail('id'),
            'rank_iii_b_id' => RankGroup::query()->where('code', 'iii-b')->valueOrFail('id'),
            'rank_iii_c_id' => RankGroup::query()->where('code', 'iii-c')->valueOrFail('id'),
            'rank_iv_a_id' => RankGroup::query()->where('code', 'iv-a')->valueOrFail('id'),
            'education_d3_id' => EducationLevel::query()->where('code', 'd3')->valueOrFail('id'),
            'education_s1_id' => EducationLevel::query()->where('code', 's1')->valueOrFail('id'),
            'education_s2_id' => EducationLevel::query()->where('code', 's2')->valueOrFail('id'),
            'staff_administration_id' => StaffType::query()->where('code', 'administration')->valueOrFail('id'),
            'staff_finance_id' => StaffType::query()->where('code', 'finance')->valueOrFail('id'),
            'staff_operator_id' => StaffType::query()->where('code', 'operator')->valueOrFail('id'),
            'staff_library_id' => StaffType::query()->where('code', 'library')->valueOrFail('id'),
        ];
    }

    /**
     * @param  array<string, string>  $references
     */
    protected function seedAdminStaffProfile(array $references): void
    {
        $admin = User::query()
            ->where('email', env('SEED_ADMIN_EMAIL', 'admin@cendekia.local'))
            ->first();

        if (! $admin) {
            return;
        }

        app(UserIdentityService::class)->syncForRole($admin->fresh(), RoleName::SuperAdmin->value);

        $admin->refresh();

        if (! $admin->profileable instanceof StaffProfile) {
            return;
        }

        $admin->profileable->fill([
            'full_name' => $admin->name,
            'email' => $admin->email,
            'phone' => '081200000001',
            'status' => UserStatus::Active->value,
            'institution_id' => $references['school_institution_id'],
            'identity_number' => '3175090101900001',
            'employee_number' => 'STF-ADM-0001',
            'birth_place' => 'Jakarta',
            'birth_date' => '1990-01-01',
            'gender' => Gender::Male,
            'address' => 'Jl. Administrasi Cendekia No. 1, Jakarta',
            'start_date' => now()->startOfYear()->toDateString(),
            'rank_group_id' => $references['rank_iv_a_id'],
            'structural_position' => 'Administrator Sistem',
            'functional_position' => 'Koordinator Platform',
            'education_level_id' => $references['education_s1_id'],
            'nuptk' => '900000000001',
            'staff_type_id' => $references['staff_operator_id'],
        ])->save();

        $this->syncCard($admin->profileable, 'ADM100082938481', 'adm-f1-f2-f3-f4');
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function dummyStaffProfiles(array $references): array
    {
        return [
            [
                'full_name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@cendekia.local',
                'phone' => '081200000002',
                'status' => UserStatus::Active->value,
                'institution_id' => $references['school_institution_id'],
                'identity_number' => '3175090202880002',
                'employee_number' => 'STF-2026-0002',
                'birth_place' => 'Bandung',
                'birth_date' => '1988-02-02',
                'gender' => Gender::Male,
                'address' => 'Jl. Melati No. 12, Bandung',
                'start_date' => '2020-07-01',
                'rank_group_id' => $references['rank_iii_b_id'],
                'structural_position' => 'Kepala Tata Usaha',
                'functional_position' => 'Administrasi Akademik',
                'education_level_id' => $references['education_s1_id'],
                'nuptk' => '900000000002',
                'staff_type_id' => $references['staff_administration_id'],
                'card_number' => '100082938482',
                'card_uid' => 'f1-f2-f3-f4-f6',
            ],
            [
                'full_name' => 'Rina Marlina',
                'email' => 'rina.marlina@cendekia.local',
                'phone' => '081200000003',
                'status' => UserStatus::Active->value,
                'institution_id' => $references['boarding_school_institution_id'],
                'identity_number' => '3175090303910003',
                'employee_number' => 'STF-2026-0003',
                'birth_place' => 'Depok',
                'birth_date' => '1991-03-03',
                'gender' => Gender::Female,
                'address' => 'Jl. Kenanga No. 7, Depok',
                'start_date' => '2021-01-15',
                'rank_group_id' => $references['rank_iii_c_id'],
                'structural_position' => 'Koordinator Keuangan',
                'functional_position' => 'Bendahara Sekolah',
                'education_level_id' => $references['education_s1_id'],
                'nuptk' => '900000000003',
                'staff_type_id' => $references['staff_finance_id'],
                'card_number' => '100082938483',
                'card_uid' => 'f1-f2-f3-f4-f7',
            ],
            [
                'full_name' => 'Bayu Pratama',
                'email' => 'bayu.pratama@cendekia.local',
                'phone' => '081200000004',
                'status' => UserStatus::Inactive->value,
                'institution_id' => $references['school_institution_id'],
                'identity_number' => '3175090404920004',
                'employee_number' => 'STF-2026-0004',
                'birth_place' => 'Bogor',
                'birth_date' => '1992-04-04',
                'gender' => Gender::Male,
                'address' => 'Jl. Cendana No. 4, Bogor',
                'start_date' => '2022-08-10',
                'rank_group_id' => $references['rank_iii_b_id'],
                'structural_position' => null,
                'functional_position' => 'Operator Sekolah',
                'education_level_id' => $references['education_d3_id'],
                'nuptk' => '900000000004',
                'staff_type_id' => $references['staff_operator_id'],
                'card_number' => '100082938484',
                'card_uid' => 'f1-f2-f3-f4-f8',
            ],
            [
                'full_name' => 'Siti Nur Aisyah',
                'email' => 'siti.aisyah@cendekia.local',
                'phone' => '081200000005',
                'status' => UserStatus::Active->value,
                'institution_id' => $references['school_institution_id'],
                'identity_number' => '3175090505930005',
                'employee_number' => 'STF-2026-0005',
                'birth_place' => 'Yogyakarta',
                'birth_date' => '1993-05-05',
                'gender' => Gender::Female,
                'address' => 'Jl. Pustaka No. 21, Yogyakarta',
                'start_date' => '2023-02-20',
                'rank_group_id' => $references['rank_iii_c_id'],
                'structural_position' => null,
                'functional_position' => 'Pengelola Perpustakaan',
                'education_level_id' => $references['education_s2_id'],
                'nuptk' => '900000000005',
                'staff_type_id' => $references['staff_library_id'],
                'card_number' => '100082938485',
                'card_uid' => 'f1-f2-f3-f4-f9',
            ],
        ];
    }

    protected function syncCard(StaffProfile $staffProfile, ?string $cardNumber, ?string $cardUid): void
    {
        $staffProfile->memberCard()->updateOrCreate(
            [],
            [
                'card_number' => (string) $cardNumber,
                'card_uid' => $cardUid,
            ],
        );
    }
}
