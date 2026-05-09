<?php

namespace App\Http\Controllers\BulkData;

use App\Enums\PermissionName;
use App\Services\BulkData\ClassroomExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassroomExcelController
{
    public function template(Request $request, ClassroomExcelService $service): StreamedResponse
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        return $service->downloadTemplate($this->type($request), $request->user());
    }

    public function export(Request $request, ClassroomExcelService $service): StreamedResponse
    {
        Gate::authorize(PermissionName::AcademicView->value);

        return $service->downloadExport($this->type($request), $request->user());
    }

    public function import(Request $request, ClassroomExcelService $service): RedirectResponse
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $validated = $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ], attributes: [
            'import_file' => 'file Excel kelas',
        ]);

        $type = $this->type($request);
        $result = $service->import($validated['import_file'], $type, $request->user());

        return $this->redirectWithResult(
            route('academic.classes.index', ['tab' => $type === 'instances' ? 'instances' : 'templates']),
            $result,
            $type === 'instances' ? 'kelas tahun ajaran' : 'master kelas',
        );
    }

    protected function type(Request $request): string
    {
        $type = (string) $request->query('type', 'templates');

        abort_unless(in_array($type, ['templates', 'instances'], true), 404);

        return $type;
    }

    /**
     * @param  array{imported_count: int, failed_count: int, errors: array<int, string>}  $result
     */
    protected function redirectWithResult(string $target, array $result, string $label): RedirectResponse
    {
        $summary = "{$result['imported_count']} {$label} berhasil diimpor dari Excel.";

        if ($result['failed_count'] === 0) {
            return redirect($target)->with('status', $summary);
        }

        $errors = collect($result['errors'])->take(3)->implode(' ');
        $message = $summary." {$result['failed_count']} baris gagal. ".$errors;

        if ($result['imported_count'] === 0) {
            return back()->with('error', $message);
        }

        return redirect($target)->with('status', $message);
    }
}
