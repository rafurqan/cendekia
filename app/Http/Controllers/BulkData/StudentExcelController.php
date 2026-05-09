<?php

namespace App\Http\Controllers\BulkData;

use App\Enums\PermissionName;
use App\Services\BulkData\StudentExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentExcelController
{
    public function template(Request $request, StudentExcelService $service): StreamedResponse
    {
        Gate::authorize(PermissionName::StudentsCreate->value);

        return $service->downloadTemplate($request->user());
    }

    public function export(Request $request, StudentExcelService $service): StreamedResponse
    {
        Gate::authorize(PermissionName::StudentsView->value);

        return $service->downloadExport($request->user());
    }

    public function import(Request $request, StudentExcelService $service): RedirectResponse
    {
        Gate::authorize(PermissionName::StudentsCreate->value);
        Gate::authorize(PermissionName::StudentsUpdate->value);

        $validated = $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ], attributes: [
            'import_file' => 'file Excel siswa',
        ]);

        $result = $service->import($validated['import_file'], $request->user());

        return $this->redirectWithResult(route('students.index'), $result, 'siswa');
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
