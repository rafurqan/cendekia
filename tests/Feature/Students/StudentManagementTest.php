<?php

namespace Tests\Feature\Students;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Students\Form;
use App\Livewire\Students\Index;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DormRoom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\Occupation;
use App\Models\Student;
use App\Models\StudentClassroomAssignment;
use App\Models\StudentTag;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_student_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/students')
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_student_index(): void
    {
        $this->actingAs($this->admin)
            ->get('/students')
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertSeeLivewire(Index::class);
    }

    public function test_authorized_user_can_view_student_create_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/students/create')
            ->assertOk()
            ->assertSee('Tambah Siswa')
            ->assertSeeLivewire(Form::class);
    }

    public function test_authorized_user_can_view_student_edit_page(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '7')->firstOrFail();
        $classroom = Classroom::query()->where('code', '7-a')->firstOrFail();

        $student = Student::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $gradeLevel->id,
            'classroom_id' => $classroom->id,
            'full_name' => 'Edit Siswa',
            'gender' => Gender::Male->value,
            'phone' => '081999999999',
            'nis' => 'SIS-EDIT-001',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin)
            ->get(route('students.edit', $student))
            ->assertOk()
            ->assertSee('Edit Siswa')
            ->assertSeeLivewire(Form::class);
    }

    public function test_admin_can_create_student_with_master_data_card_tags_and_guardians(): void
    {
        config()->set('cendekia.storage.media_disk', 'public');
        Storage::fake('public');

        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '10')->firstOrFail();
        $major = Major::query()->where('code', 'science')->firstOrFail();
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', (string) $classroom->institution_id)
            ->set('previousSchoolName', 'SMP Harapan')
            ->set('previousSchoolNpsn', '11223344')
            ->set('fullName', 'Siswa Baru')
            ->set('nis', 'SIS-0001')
            ->set('nisn', '0088990011')
            ->set('kipNumber', 'KIP-TEST-001')
            ->set('birthPlace', 'Bandung')
            ->set('identityNumber', '3174012201900991')
            ->set('birthDate', '2010-01-22')
            ->set('academicYearId', $academicYear->id)
            ->set('gender', Gender::Female->value)
            ->set('gradeLevelId', $gradeLevel->id)
            ->set('address', 'Jl. Siswa No. 10')
            ->set('email', 'siswa.baru@example.com')
            ->set('majorId', $major->id)
            ->set('classroomId', $classroom->id)
            ->set('phone', '081234567892')
            ->set('dormRoomId', DormRoom::query()->first()?->id ?? '')
            ->set('cardNumber', '500082938481')
            ->set('cardUid', 'u1-u2-u3-u4-u5')
            ->set('cardPin', '123456')
            ->set('cardPinConfirmation', '123456')
            ->set('selectedTagIds', StudentTag::query()->take(2)->pluck('id')->all())
            ->set('fatherName', 'Ayah Siswa')
            ->set('fatherIdentityNumber', '3174012201900771')
            ->set('fatherOccupationId', Occupation::query()->firstOrFail()->id)
            ->set('fatherPhone', '081111111111')
            ->set('motherName', 'Ibu Siswa')
            ->set('motherIdentityNumber', '3174012201900772')
            ->set('motherOccupationId', Occupation::query()->skip(1)->firstOrFail()->id)
            ->set('motherPhone', '082222222222')
            ->set('photo', UploadedFile::fake()->image('student-photo.png'))
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::query()->where('nis', 'SIS-0001')->firstOrFail();

        $this->assertSame('Siswa Baru', $student->full_name);
        $this->assertSame('500082938481', $student->memberCard?->card_number);
        $this->assertTrue(Hash::check('123456', (string) $student->memberCard?->pin_hash));
        $this->assertTrue($student->user?->hasRole(RoleName::Student->value) ?? false);
        $this->assertNotNull($student->photo_path);
        $this->assertCount(2, $student->fresh('tags')->tags);
        $this->assertCount(2, $student->fresh('guardians')->guardians);
        $this->assertDatabaseHas('student_classroom_assignments', [
            'student_id' => $student->id,
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'classroom_id' => $classroom->id,
            'is_active' => true,
        ]);
        Storage::disk(config('cendekia.storage.media_disk'))->assertExists($student->photo_path);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'students.created',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Siswa Baru',
        ]);
    }

    public function test_student_photo_must_match_allowed_image_mime_type(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '10')->firstOrFail();
        $major = Major::query()->where('code', 'science')->firstOrFail();
        $classroom = Classroom::query()->where('code', '10-ipa-1')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', (string) $classroom->institution_id)
            ->set('fullName', 'Siswa Foto Berbahaya')
            ->set('nis', 'SIS-MIME-001')
            ->set('academicYearId', $academicYear->id)
            ->set('gender', Gender::Female->value)
            ->set('gradeLevelId', $gradeLevel->id)
            ->set('majorId', $major->id)
            ->set('classroomId', $classroom->id)
            ->set('phone', '081200000001')
            ->set('photo', UploadedFile::fake()->create('student-photo.jpg', 10, 'application/x-php'))
            ->call('save')
            ->assertHasErrors(['photo' => 'mimes']);

        $this->assertDatabaseMissing('students', ['nis' => 'SIS-MIME-001']);
    }

    public function test_admin_can_update_student_from_dedicated_edit_form(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '7')->firstOrFail();
        $classroom = Classroom::query()->where('code', '7-a')->firstOrFail();

        $student = Student::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $gradeLevel->id,
            'classroom_id' => $classroom->id,
            'full_name' => 'Siswa Lama',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'nis' => 'SIS-0002',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Form::class, ['studentId' => $student->id])
            ->set('fullName', 'Siswa Baru')
            ->set('phone', '082222222222')
            ->set('fatherName', 'Ayah Baru')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('students.index', absolute: false));

        $student->refresh();

        $this->assertSame('Siswa Baru', $student->full_name);
        $this->assertSame('082222222222', $student->phone);
        $this->assertTrue(
            StudentClassroomAssignment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $academicYear->id)
                ->where('classroom_id', $classroom->id)
                ->where('institution_id', $classroom->institution_id)
                ->where('is_active', true)
                ->exists(),
        );
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'students.updated',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Siswa Baru',
        ]);
    }

    public function test_student_management_search_and_filters_work(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '7')->firstOrFail();
        $classroom = Classroom::query()->where('code', '7-a')->firstOrFail();

        Student::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $gradeLevel->id,
            'classroom_id' => $classroom->id,
            'full_name' => 'Siswa Matematika',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'nis' => 'SRH-001',
            'status' => UserStatus::Active->value,
        ]);

        Student::query()->create([
            'institution_id' => $classroom->institution_id,
            'academic_year_id' => $academicYear->id,
            'grade_level_id' => $gradeLevel->id,
            'classroom_id' => $classroom->id,
            'full_name' => 'Siswa Bahasa',
            'gender' => Gender::Female->value,
            'phone' => '082222222222',
            'nis' => 'SRH-002',
            'status' => UserStatus::Inactive->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('search', 'Matematika')
            ->set('institutionFilter', (string) $classroom->institution_id)
            ->set('academicYearFilter', $academicYear->id)
            ->set('gradeLevelFilter', $gradeLevel->id)
            ->set('statusFilter', UserStatus::Active->value)
            ->assertSee('Siswa Matematika')
            ->assertDontSee('Siswa Bahasa');
    }
}
