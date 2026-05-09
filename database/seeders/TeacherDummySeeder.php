<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\EducationLevel;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Services\MemberCardService;
use App\Services\MobileAccountProvisioningService;
use Illuminate\Database\Seeder;

class TeacherDummySeeder extends Seeder
{
    public function run(): void
    {
        $references = $this->references();

        foreach ($this->dummyTeachers($references) as $record) {
            $cardNumber = $record['card_number'] ?? null;
            $cardUid = $record['card_uid'] ?? null;
            $cardPin = $record['card_pin'] ?? null;

            unset($record['card_number'], $record['card_uid'], $record['card_pin']);

            $teacher = Teacher::query()->updateOrCreate(
                ['employee_number' => $record['employee_number']],
                $record,
            );

            $this->syncCard($teacher, $cardNumber, $cardUid, $cardPin);
            app(MobileAccountProvisioningService::class)->sync($teacher->fresh('memberCard'), RoleName::Teacher, filled($cardPin));
        }
    }

    /**
     * @return array<string, string>
     */
    protected function references(): array
    {
        return [
            'boarding_school_institution_id' => StaffInstitution::query()->where('code', 'boarding-school')->valueOrFail('id'),
            'madrasah_institution_id' => StaffInstitution::query()->where('code', 'madrasah')->valueOrFail('id'),
            'rank_iii_b_id' => RankGroup::query()->where('code', 'iii-b')->valueOrFail('id'),
            'rank_iii_c_id' => RankGroup::query()->where('code', 'iii-c')->valueOrFail('id'),
            'education_s1_id' => EducationLevel::query()->where('code', 's1')->valueOrFail('id'),
            'education_s2_id' => EducationLevel::query()->where('code', 's2')->valueOrFail('id'),
            'teacher_subject_id' => TeacherType::query()->where('code', 'subject-teacher')->valueOrFail('id'),
            'teacher_homeroom_id' => TeacherType::query()->where('code', 'homeroom-teacher')->valueOrFail('id'),
            'teacher_counseling_id' => TeacherType::query()->where('code', 'counseling-teacher')->valueOrFail('id'),
        ];
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function dummyTeachers(array $references): array
    {
        return [
            [
                'full_name' => 'Muhammad Iqbal',
                'email' => 'muhammad.iqbal@cendekia.local',
                'phone' => '081300000101',
                'status' => UserStatus::Active->value,
                'institution_id' => $references['boarding_school_institution_id'],
                'identity_number' => '3175090606940006',
                'employee_number' => 'GRU-2026-0001',
                'birth_place' => 'Semarang',
                'birth_date' => '1994-06-06',
                'gender' => Gender::Male,
                'address' => 'Jl. Kenari No. 15, Semarang',
                'start_date' => '2022-07-01',
                'rank_group_id' => $references['rank_iii_b_id'],
                'structural_position' => null,
                'functional_position' => 'Guru Matematika',
                'education_level_id' => $references['education_s1_id'],
                'nuptk' => '910000000001',
                'teacher_type_id' => $references['teacher_subject_id'],
                'card_number' => '200082938481',
                'card_uid' => 'g1-g2-g3-g4-g5',
                'card_pin' => env('SEED_MOBILE_PIN', '123456'),
                'nip' => null,
                'employee_type' => 'permanent',
            ],
            [
                'full_name' => 'Dewi Lestari',
                'email' => 'dewi.lestari@cendekia.local',
                'phone' => '081300000102',
                'status' => UserStatus::Active->value,
                'institution_id' => $references['boarding_school_institution_id'],
                'identity_number' => '3175090707950007',
                'employee_number' => 'GRU-2026-0002',
                'birth_place' => 'Solo',
                'birth_date' => '1995-07-07',
                'gender' => Gender::Female,
                'address' => 'Jl. Pendidikan No. 8, Solo',
                'start_date' => '2023-01-09',
                'rank_group_id' => $references['rank_iii_c_id'],
                'structural_position' => 'Koordinator Wali Kelas',
                'functional_position' => 'Guru Bahasa Indonesia',
                'education_level_id' => $references['education_s2_id'],
                'nuptk' => '910000000002',
                'teacher_type_id' => $references['teacher_homeroom_id'],
                'card_number' => '200082938482',
                'card_uid' => 'g1-g2-g3-g4-g6',
                'card_pin' => env('SEED_MOBILE_PIN', '123456'),
                'nip' => null,
                'employee_type' => 'permanent',
            ],
            [
                'full_name' => 'Nur Hidayah',
                'email' => 'nur.hidayah@cendekia.local',
                'phone' => '081300000103',
                'status' => UserStatus::Inactive->value,
                'institution_id' => $references['madrasah_institution_id'],
                'identity_number' => '3175090808960008',
                'employee_number' => 'GRU-2026-0003',
                'birth_place' => 'Tasikmalaya',
                'birth_date' => '1996-08-08',
                'gender' => Gender::Female,
                'address' => 'Jl. Mawar No. 3, Tasikmalaya',
                'start_date' => '2024-02-14',
                'rank_group_id' => $references['rank_iii_b_id'],
                'structural_position' => null,
                'functional_position' => 'Guru BK',
                'education_level_id' => $references['education_s1_id'],
                'nuptk' => '910000000003',
                'teacher_type_id' => $references['teacher_counseling_id'],
                'card_number' => '200082938483',
                'card_uid' => 'g1-g2-g3-g4-g7',
                'card_pin' => env('SEED_MOBILE_PIN', '123456'),
                'nip' => null,
                'employee_type' => 'contract',
            ],
        ];
    }

    protected function syncCard(Teacher $teacher, ?string $cardNumber, ?string $cardUid, ?string $cardPin): void
    {
        app(MemberCardService::class)->sync($teacher, $cardNumber, $cardUid, $cardPin);
    }
}
