<?php

namespace Tests\Feature\BulkExcel;

use App\Enums\Gender;
use App\Enums\RoleName;
use App\Models\ClassroomTemplate;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffMasterDataSeeder;
use Database\Seeders\StudentMasterDataSeeder;
use Database\Seeders\TeacherMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BulkExcelImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StaffMasterDataSeeder::class);
        $this->seed(TeacherMasterDataSeeder::class);
        $this->seed(StudentMasterDataSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->syncRoles([RoleName::Admin->value]);
    }

    public function test_student_excel_template_export_and_import_work(): void
    {
        $studentTemplateResponse = $this->actingAs($this->admin)
            ->get(route('students.excel.template'));

        $studentTemplateResponse
            ->assertOk()
            ->assertDownload('template-import-siswa.xlsx');

        $this->assertWorkbookHasDropdowns($studentTemplateResponse->streamedContent(), [
            'institution_code',
            'gender',
            'academic_year',
            'classroom_code',
            'status',
        ]);

        $this->actingAs($this->admin)
            ->get(route('students.excel.export'))
            ->assertOk()
            ->assertDownload('export-siswa.xlsx');

        $upload = $this->xlsxUpload([
            'institution_code',
            'nis',
            'nisn',
            'full_name',
            'gender',
            'phone',
            'academic_year',
            'classroom_code',
            'email',
            'card_number',
            'card_pin',
            'status',
        ], [
            ['madrasah', 'SIS-XL-001', '9911002201', 'Siswa Excel', 'female', '081200000901', '2026/2027', '7-a', 'siswa.excel@example.test', 'CARD-SIS-XL-001', '123456', 'active'],
        ], 'siswa.xlsx');

        $this->actingAs($this->admin)
            ->post(route('students.excel.import'), ['import_file' => $upload])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('status');

        $student = Student::query()->where('nis', 'SIS-XL-001')->firstOrFail();

        $this->assertSame('Siswa Excel', $student->full_name);
        $this->assertSame(Gender::Female, $student->gender);
        $this->assertSame('CARD-SIS-XL-001', $student->memberCard?->card_number);
        $this->assertTrue(Hash::check('123456', (string) $student->memberCard?->pin_hash));

        $updateUpload = $this->xlsxUpload([
            'institution_code',
            'nis',
            'full_name',
            'gender',
            'phone',
            'academic_year',
            'classroom_code',
        ], [
            ['madrasah', 'SIS-XL-001', 'Siswa Excel Update', 'female', '081200000901', '2026/2027', '7-a'],
        ], 'siswa-update.xlsx');

        $this->actingAs($this->admin)
            ->post(route('students.excel.import'), ['import_file' => $updateUpload])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('status');

        $student->refresh();

        $this->assertSame('Siswa Excel Update', $student->full_name);
        $this->assertSame('CARD-SIS-XL-001', $student->memberCard?->card_number);
        $this->assertTrue(Hash::check('123456', (string) $student->memberCard?->pin_hash));
    }

    public function test_teacher_excel_template_export_and_import_work(): void
    {
        $teacherTemplateResponse = $this->actingAs($this->admin)
            ->get(route('teachers.excel.template'));

        $teacherTemplateResponse
            ->assertOk()
            ->assertDownload('template-import-guru.xlsx');

        $this->assertWorkbookHasDropdowns($teacherTemplateResponse->streamedContent(), [
            'institution_code',
            'gender',
            'teacher_type_code',
            'status',
        ]);

        $this->actingAs($this->admin)
            ->get(route('teachers.excel.export'))
            ->assertOk()
            ->assertDownload('export-guru.xlsx');

        $upload = $this->xlsxUpload([
            'institution_code',
            'employee_number',
            'full_name',
            'gender',
            'phone',
            'teacher_type_code',
            'email',
            'card_number',
            'card_pin',
            'status',
        ], [
            ['school', 'GRU-XL-001', 'Guru Excel', 'male', '081200000902', 'subject-teacher', 'guru.excel@example.test', 'CARD-GRU-XL-001', '654321', 'active'],
        ], 'guru.xlsx');

        $this->actingAs($this->admin)
            ->post(route('teachers.excel.import'), ['import_file' => $upload])
            ->assertRedirect(route('teachers.index'))
            ->assertSessionHas('status');

        $teacher = Teacher::query()->where('employee_number', 'GRU-XL-001')->firstOrFail();

        $this->assertSame('Guru Excel', $teacher->full_name);
        $this->assertSame(Gender::Male, $teacher->gender);
        $this->assertSame('CARD-GRU-XL-001', $teacher->memberCard?->card_number);
        $this->assertTrue(Hash::check('654321', (string) $teacher->memberCard?->pin_hash));

        $updateUpload = $this->xlsxUpload([
            'institution_code',
            'employee_number',
            'full_name',
            'gender',
            'phone',
            'teacher_type_code',
        ], [
            ['school', 'GRU-XL-001', 'Guru Excel Update', 'male', '081200000902', 'subject-teacher'],
        ], 'guru-update.xlsx');

        $this->actingAs($this->admin)
            ->post(route('teachers.excel.import'), ['import_file' => $updateUpload])
            ->assertRedirect(route('teachers.index'))
            ->assertSessionHas('status');

        $teacher->refresh();

        $this->assertSame('Guru Excel Update', $teacher->full_name);
        $this->assertSame('CARD-GRU-XL-001', $teacher->memberCard?->card_number);
        $this->assertTrue(Hash::check('654321', (string) $teacher->memberCard?->pin_hash));
    }

    public function test_classroom_template_and_instance_excel_import_work(): void
    {
        $classroomTemplateResponse = $this->actingAs($this->admin)
            ->get(route('academic.classes.excel.template', ['type' => 'templates']));

        $classroomTemplateResponse
            ->assertOk()
            ->assertDownload('template-import-master-kelas.xlsx');

        $this->assertWorkbookHasDropdowns($classroomTemplateResponse->streamedContent(), [
            'institution_code',
            'grade_level_code',
            'major_code',
            'is_active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('academic.classes.excel.export', ['type' => 'instances']))
            ->assertOk()
            ->assertDownload('export-kelas-tahun-ajaran.xlsx');

        $templateUpload = $this->xlsxUpload([
            'institution_code',
            'grade_level_code',
            'major_code',
            'code',
            'name',
            'sort_order',
            'is_active',
        ], [
            ['madrasah', '9', '', '9-b', '9B', '30', 'active'],
        ], 'master-kelas.xlsx');

        $this->actingAs($this->admin)
            ->post(route('academic.classes.excel.import', ['type' => 'templates']), ['import_file' => $templateUpload])
            ->assertRedirect(route('academic.classes.index', ['tab' => 'templates']))
            ->assertSessionHas('status');

        $template = ClassroomTemplate::query()
            ->where('code', '9-b')
            ->firstOrFail();

        $this->assertSame('9B', $template->name);

        $instanceUpload = $this->xlsxUpload([
            'institution_code',
            'academic_year',
            'classroom_template_code',
            'code',
            'name',
            'sort_order',
            'is_active',
        ], [
            ['madrasah', '2027/2028', '9-b', '9-b', '9B 2027/2028', '30', 'active'],
        ], 'kelas-tahun-ajaran.xlsx');

        $this->actingAs($this->admin)
            ->post(route('academic.classes.excel.import', ['type' => 'instances']), ['import_file' => $instanceUpload])
            ->assertRedirect(route('academic.classes.index', ['tab' => 'instances']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('classrooms', [
            'classroom_template_id' => $template->id,
            'code' => '9-b',
            'name' => '9B 2027/2028',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function xlsxUpload(array $headers, array $rows, string $fileName): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $column => $header) {
            $sheet->setCellValue([$column + 1, 1], $header);
        }

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $column => $value) {
                $sheet->setCellValue([$column + 1, $rowIndex + 2], $value);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'cendekia-xlsx-');
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            $fileName,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    /**
     * @param  array<int, string>  $headers
     */
    protected function assertWorkbookHasDropdowns(string $content, array $headers): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cendekia-template-');
        file_put_contents($path, $content);

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $referenceSheet = $spreadsheet->getSheetByName('Referensi');

        $this->assertNotNull($referenceSheet);

        $headerColumns = [];
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($column = 1; $column <= $highestColumn; $column++) {
            $header = (string) $sheet->getCell([$column, 1])->getValue();

            if ($header !== '') {
                $headerColumns[$header] = $column;
            }
        }

        foreach ($headers as $header) {
            $this->assertArrayHasKey($header, $headerColumns);

            $validation = $sheet->getCell([$headerColumns[$header], 2])->getDataValidation();

            $this->assertSame(DataValidation::TYPE_LIST, $validation->getType());
            $this->assertStringContainsString('Referensi', (string) $validation->getFormula1());
        }

        $spreadsheet->disconnectWorksheets();
        unlink($path);
    }
}
