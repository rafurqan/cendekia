<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\GuardianRelation;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DormRoom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\Occupation;
use App\Models\ParentProfile;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\StudentGuardian;
use App\Models\StudentTag;
use App\Services\MemberCardService;
use App\Services\MobileAccountProvisioningService;
use Illuminate\Database\Seeder;

class StudentDummySeeder extends Seeder
{
    public function run(): void
    {
        $references = $this->references();

        foreach ($this->dummyStudents($references) as $record) {
            $cardNumber = $record['card_number'] ?? null;
            $cardUid = $record['card_uid'] ?? null;
            $cardPin = $record['card_pin'] ?? null;
            $tagCodes = $record['tag_codes'] ?? [];
            $father = $record['father'] ?? [];
            $mother = $record['mother'] ?? [];

            unset($record['card_number'], $record['card_uid'], $record['card_pin'], $record['tag_codes'], $record['father'], $record['mother']);

            $student = Student::query()->updateOrCreate(
                ['nis' => $record['nis']],
                $record,
            );

            $this->syncClassroomAssignment($student);
            $this->syncCard($student, $cardNumber, $cardUid, $cardPin);
            app(MobileAccountProvisioningService::class)->sync($student->fresh('memberCard'), RoleName::Student, filled($cardPin));
            $this->syncTags($student, $tagCodes);
            $this->syncGuardian($student, GuardianRelation::Father, $father);
            $this->syncGuardian($student, GuardianRelation::Mother, $mother);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function references(): array
    {
        return [
            'madrasah_institution_id' => StaffInstitution::query()->where('code', 'madrasah')->valueOrFail('id'),
            'boarding_school_institution_id' => StaffInstitution::query()->where('code', 'boarding-school')->valueOrFail('id'),
            'academic_year_id' => AcademicYear::query()->where('name', '2026/2027')->valueOrFail('id'),
            'grade_7_id' => GradeLevel::query()->where('code', '7')->valueOrFail('id'),
            'grade_10_id' => GradeLevel::query()->where('code', '10')->valueOrFail('id'),
            'class_7a_id' => Classroom::query()
                ->where('institution_id', StaffInstitution::query()->where('code', 'madrasah')->valueOrFail('id'))
                ->where('academic_year_id', AcademicYear::query()->where('name', '2026/2027')->valueOrFail('id'))
                ->where('code', '7-a')
                ->valueOrFail('id'),
            'class_10_ipa_1_id' => Classroom::query()
                ->where('institution_id', StaffInstitution::query()->where('code', 'boarding-school')->valueOrFail('id'))
                ->where('academic_year_id', AcademicYear::query()->where('name', '2026/2027')->valueOrFail('id'))
                ->where('code', '10-ipa-1')
                ->valueOrFail('id'),
            'major_science_id' => Major::query()->where('code', 'science')->valueOrFail('id'),
            'dorm_room_a1_id' => DormRoom::query()->where('code', 'a1')->valueOrFail('id'),
            'occupation_teacher_id' => Occupation::query()->where('code', 'teacher')->valueOrFail('id'),
            'occupation_entrepreneur_id' => Occupation::query()->where('code', 'entrepreneur')->valueOrFail('id'),
            'occupation_private_employee_id' => Occupation::query()->where('code', 'private-employee')->valueOrFail('id'),
        ];
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function dummyStudents(array $references): array
    {
        return [
            [
                'institution_id' => $references['madrasah_institution_id'],
                'previous_school_name' => 'SD Cendekia 01',
                'previous_school_npsn' => '20202020',
                'identity_number' => '3175090909970009',
                'kip_number' => 'KIP-0001-2026',
                'full_name' => 'Alya Putri Ramadhani',
                'email' => 'alya.putri@cendekia.local',
                'phone' => '081400000101',
                'status' => UserStatus::Active->value,
                'nis' => 'SIS-2026-0001',
                'nisn' => '0076543210',
                'birth_place' => 'Bandung',
                'birth_date' => '2011-09-09',
                'gender' => Gender::Female->value,
                'address' => 'Jl. Anggrek No. 9, Bandung',
                'academic_year_id' => $references['academic_year_id'],
                'grade_level_id' => $references['grade_7_id'],
                'classroom_id' => $references['class_7a_id'],
                'major_id' => null,
                'dorm_room_id' => null,
                'card_number' => '400082938481',
                'card_uid' => 's1-s2-s3-s4-s5',
                'card_pin' => env('SEED_MOBILE_PIN', '123456'),
                'tag_codes' => ['beasiswa'],
                'father' => [
                    'full_name' => 'Ridwan Ramadhani',
                    'identity_number' => '3175090101700001',
                    'occupation_id' => $references['occupation_teacher_id'],
                    'phone' => '081500000101',
                ],
                'mother' => [
                    'full_name' => 'Sinta Maharani',
                    'identity_number' => '3175090202750002',
                    'occupation_id' => $references['occupation_entrepreneur_id'],
                    'phone' => '081500000102',
                ],
            ],
            [
                'institution_id' => $references['boarding_school_institution_id'],
                'previous_school_name' => 'SMP Cendekia 02',
                'previous_school_npsn' => '30303030',
                'identity_number' => '3175091010980010',
                'kip_number' => null,
                'full_name' => 'Fikri Maulana',
                'email' => 'fikri.maulana@cendekia.local',
                'phone' => '081400000102',
                'status' => UserStatus::Active->value,
                'nis' => 'SIS-2026-0002',
                'nisn' => '0076543211',
                'birth_place' => 'Tasikmalaya',
                'birth_date' => '2010-10-10',
                'gender' => Gender::Male->value,
                'address' => 'Jl. Pendidikan No. 20, Tasikmalaya',
                'academic_year_id' => $references['academic_year_id'],
                'grade_level_id' => $references['grade_10_id'],
                'classroom_id' => $references['class_10_ipa_1_id'],
                'major_id' => $references['major_science_id'],
                'dorm_room_id' => $references['dorm_room_a1_id'],
                'card_number' => '400082938482',
                'card_uid' => 's1-s2-s3-s4-s6',
                'card_pin' => env('SEED_MOBILE_PIN', '123456'),
                'tag_codes' => ['boarding', 'tahfidz'],
                'father' => [
                    'full_name' => 'Hendra Maulana',
                    'identity_number' => '3175090303800003',
                    'occupation_id' => $references['occupation_private_employee_id'],
                    'phone' => '081500000103',
                ],
                'mother' => [
                    'full_name' => 'Lina Marlina',
                    'identity_number' => '3175090404850004',
                    'occupation_id' => $references['occupation_teacher_id'],
                    'phone' => '081500000104',
                ],
            ],
        ];
    }

    protected function syncCard(Student $student, ?string $cardNumber, ?string $cardUid, ?string $cardPin): void
    {
        app(MemberCardService::class)->sync($student, $cardNumber, $cardUid, $cardPin);
    }

    /**
     * @param  array<int, string>  $tagCodes
     */
    protected function syncTags(Student $student, array $tagCodes): void
    {
        $tagIds = StudentTag::query()
            ->whereIn('code', $tagCodes)
            ->pluck('id')
            ->all();

        $student->tags()->sync($tagIds);
    }

    /**
     * @param  array<string, mixed>  $guardianData
     */
    protected function syncGuardian(Student $student, GuardianRelation $relation, array $guardianData): void
    {
        $parentProfile = ParentProfile::query()->updateOrCreate(
            [
                'identity_number' => $guardianData['identity_number'],
            ],
            [
                'full_name' => $guardianData['full_name'],
                'email' => null,
                'phone' => $guardianData['phone'] ?? null,
                'status' => $student->status,
                'relation' => $relation->value,
                'occupation_id' => $guardianData['occupation_id'] ?? null,
                'address' => $student->address,
            ],
        );

        StudentGuardian::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'relation' => $relation->value,
            ],
            [
                'parent_profile_id' => $parentProfile->id,
            ],
        );
    }

    protected function syncClassroomAssignment(Student $student): void
    {
        if (! $student->academicYear || blank($student->classroom_id)) {
            return;
        }

        StudentClassroomAssignment::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $student->academic_year_id,
                'classroom_id' => $student->classroom_id,
                'started_at' => $student->academicYear->start_date,
            ],
            [
                'institution_id' => $student->institution_id,
                'ended_at' => $student->academicYear->end_date,
                'notes' => 'Sinkron dari StudentDummySeeder.',
                'is_active' => true,
            ],
        );
    }
}
