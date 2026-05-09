<?php

namespace Tests\Feature\Teachers;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Livewire\Teachers\Form;
use App\Livewire\Teachers\Index;
use App\Models\EducationLevel;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\Teacher;
use App\Models\TeacherType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_teacher_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/teachers')
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_teacher_index(): void
    {
        $this->actingAs($this->admin)
            ->get('/teachers')
            ->assertOk()
            ->assertSee('Data Guru')
            ->assertSeeLivewire(Index::class);
    }

    public function test_authorized_user_can_view_teacher_create_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/teachers/create')
            ->assertOk()
            ->assertSee('Tambah Guru')
            ->assertSeeLivewire(Form::class);
    }

    public function test_authorized_user_can_view_teacher_edit_page(): void
    {
        $teacher = Teacher::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Edit Guru',
            'gender' => Gender::Male->value,
            'phone' => '081999999999',
            'employee_number' => 'GRU-EDIT-001',
            'teacher_type_id' => TeacherType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin)
            ->get(route('teachers.edit', $teacher))
            ->assertOk()
            ->assertSee('Edit Guru')
            ->assertSeeLivewire(Form::class);
    }

    public function test_admin_can_create_teacher_with_master_data_and_photo(): void
    {
        config()->set('cendekia.storage.media_disk', 'public');
        Storage::fake('public');

        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', StaffInstitution::query()->firstOrFail()->id)
            ->set('fullName', 'Budi Santoso')
            ->set('identityNumber', '3174012201900009')
            ->set('startDate', '2025-07-01')
            ->set('birthPlace', 'Yogyakarta')
            ->set('birthDate', '1990-01-22')
            ->set('gender', Gender::Male->value)
            ->set('address', 'Jl. Guru Utama No. 10')
            ->set('educationLevelId', EducationLevel::query()->firstOrFail()->id)
            ->set('email', 'budi.guru@example.com')
            ->set('nuptk', '2234567890123456')
            ->set('phone', '081234567891')
            ->set('teacherTypeId', TeacherType::query()->firstOrFail()->id)
            ->set('employeeNumber', 'GRU-0001')
            ->set('rankGroupId', RankGroup::query()->firstOrFail()->id)
            ->set('cardNumber', '300082938481')
            ->set('cardUid', 't1-t2-t3-t4-t5')
            ->set('cardPin', '654321')
            ->set('cardPinConfirmation', '654321')
            ->set('status', UserStatus::Active->value)
            ->set('photo', UploadedFile::fake()->image('teacher-photo.png'))
            ->call('save')
            ->assertHasNoErrors();

        $teacher = Teacher::query()->where('employee_number', 'GRU-0001')->firstOrFail();

        $this->assertSame('Budi Santoso', $teacher->full_name);
        $this->assertSame('300082938481', $teacher->memberCard?->card_number);
        $this->assertTrue(Hash::check('654321', (string) $teacher->memberCard?->pin_hash));
        $this->assertTrue($teacher->user?->hasRole(RoleName::Teacher->value) ?? false);
        $this->assertNotNull($teacher->photo_path);
        Storage::disk(config('cendekia.storage.media_disk'))->assertExists($teacher->photo_path);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'teachers.created',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Budi Santoso',
        ]);
    }

    public function test_teacher_photo_must_match_allowed_image_mime_type(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Form::class)
            ->set('institutionId', StaffInstitution::query()->firstOrFail()->id)
            ->set('fullName', 'Guru Foto Berbahaya')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081200000002')
            ->set('teacherTypeId', TeacherType::query()->firstOrFail()->id)
            ->set('employeeNumber', 'GRU-MIME-001')
            ->set('status', UserStatus::Active->value)
            ->set('photo', UploadedFile::fake()->create('teacher-photo.jpg', 10, 'application/x-php'))
            ->call('save')
            ->assertHasErrors(['photo' => 'mimes']);

        $this->assertDatabaseMissing('teachers', ['employee_number' => 'GRU-MIME-001']);
    }

    public function test_admin_can_update_teacher_from_dedicated_edit_form(): void
    {
        $teacher = Teacher::query()->create([
            'institution_id' => StaffInstitution::query()->firstOrFail()->id,
            'full_name' => 'Guru Lama',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'employee_number' => 'GRU-0002',
            'teacher_type_id' => TeacherType::query()->firstOrFail()->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Form::class, ['teacherId' => $teacher->id])
            ->set('fullName', 'Guru Baru')
            ->set('phone', '082222222222')
            ->set('status', UserStatus::Inactive->value)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('teachers.index', absolute: false));

        $teacher->refresh();

        $this->assertSame('Guru Baru', $teacher->full_name);
        $this->assertSame('082222222222', $teacher->phone);
        $this->assertSame(UserStatus::Inactive->value, $teacher->status);
        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'teachers.updated',
            'actor_user_id' => $this->admin->id,
            'subject_label' => 'Guru Baru',
        ]);
    }

    public function test_teacher_management_search_and_filters_work(): void
    {
        $schoolInstitution = StaffInstitution::query()->where('code', 'school')->firstOrFail();
        $madrasahInstitution = StaffInstitution::query()->where('code', 'madrasah')->firstOrFail();
        $subjectTeacherType = TeacherType::query()->where('code', 'subject-teacher')->firstOrFail();
        $homeroomTeacherType = TeacherType::query()->where('code', 'homeroom-teacher')->firstOrFail();

        Teacher::query()->create([
            'institution_id' => $schoolInstitution->id,
            'full_name' => 'Guru Matematika',
            'gender' => Gender::Male->value,
            'phone' => '081111111111',
            'employee_number' => 'MAT-001',
            'teacher_type_id' => $subjectTeacherType->id,
            'status' => UserStatus::Active->value,
        ]);

        Teacher::query()->create([
            'institution_id' => $madrasahInstitution->id,
            'full_name' => 'Wali Kelas A',
            'gender' => Gender::Female->value,
            'phone' => '082222222222',
            'employee_number' => 'WKL-001',
            'teacher_type_id' => $homeroomTeacherType->id,
            'status' => UserStatus::Inactive->value,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(Index::class)
            ->set('search', 'Matematika')
            ->set('institutionFilter', $schoolInstitution->id)
            ->set('teacherTypeFilter', $subjectTeacherType->id)
            ->set('statusFilter', UserStatus::Active->value)
            ->assertSee('Guru Matematika')
            ->assertDontSee('Wali Kelas A');
    }
}
