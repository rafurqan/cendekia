<?php

namespace Tests\Feature\Academic;

use App\Enums\RoleName;
use App\Livewire\Academic\ClassIndex;
use App\Models\ClassroomTemplate;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\StaffInstitution;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClassroomTemplateManagementTest extends TestCase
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

    public function test_admin_can_create_and_update_classroom_template_from_class_page(): void
    {
        $institution = StaffInstitution::query()->where('code', 'madrasah')->firstOrFail();
        $gradeLevel = GradeLevel::query()->where('code', '7')->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('openCreateTemplateModal')
            ->assertSet('showTemplateFormModal', true)
            ->set('templateForm.institution_id', $institution->id)
            ->set('templateForm.grade_level_id', $gradeLevel->id)
            ->set('templateForm.major_id', '')
            ->set('templateForm.code', '7-b')
            ->set('templateForm.name', '7B')
            ->set('templateForm.sort_order', 15)
            ->set('templateForm.is_active', true)
            ->call('saveTemplate')
            ->assertHasNoErrors()
            ->assertSet('showTemplateFormModal', false);

        $template = ClassroomTemplate::query()
            ->where('institution_id', $institution->id)
            ->where('code', '7-b')
            ->firstOrFail();

        Livewire::test(ClassIndex::class)
            ->call('openEditTemplateModal', $template->id)
            ->assertSet('showTemplateFormModal', true)
            ->set('templateForm.name', '7B Reguler')
            ->set('templateForm.sort_order', 18)
            ->call('saveTemplate')
            ->assertHasNoErrors()
            ->assertSet('showTemplateFormModal', false);

        $this->assertDatabaseHas('classroom_templates', [
            'id' => $template->id,
            'name' => '7B Reguler',
            'sort_order' => 18,
        ]);
    }

    public function test_used_classroom_template_can_be_deactivated_but_not_deleted(): void
    {
        $template = ClassroomTemplate::query()
            ->where('code', '7-a')
            ->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('toggleTemplateStatus', $template->id)
            ->assertHasNoErrors()
            ->assertSet('bannerStyle', 'success');

        $this->assertDatabaseHas('classroom_templates', [
            'id' => $template->id,
            'is_active' => false,
        ]);

        Livewire::test(ClassIndex::class)
            ->call('confirmDeleteTemplate', $template->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteTemplate')
            ->assertHasErrors(['templateDelete']);
    }

    public function test_unused_classroom_template_can_be_deleted(): void
    {
        $template = ClassroomTemplate::query()->create([
            'institution_id' => StaffInstitution::query()->where('code', 'school')->valueOrFail('id'),
            'grade_level_id' => GradeLevel::query()->where('code', '8')->valueOrFail('id'),
            'major_id' => Major::query()->where('code', 'language')->valueOrFail('id'),
            'code' => '8-bahasa-1',
            'name' => '8 Bahasa 1',
            'sort_order' => 50,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ClassIndex::class)
            ->call('confirmDeleteTemplate', $template->id)
            ->assertSet('showDeleteModal', true)
            ->call('deleteTemplate')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('classroom_templates', [
            'id' => $template->id,
        ]);
    }
}
