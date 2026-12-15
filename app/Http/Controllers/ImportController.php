<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV;
use OpenSpout\Reader\XLSX;

class ImportController extends Controller
{
    private const FIELDS = ['students' => ['name', 'email', 'student_id', 'major', 'phone'], 'companies' => ['name', 'industry', 'email', 'phone', 'address']];

    public function index()
    {
        return view('portal.imports', ['fields' => self::FIELDS]);
    }

    public function template(string $type)
    {
        abort_unless(isset(self::FIELDS[$type]), 404);

        return response(implode(',', self::FIELDS[$type])."\r\n", 200, [
            'Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="'.$type.'.csv"']);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:students,companies', 'sheet' => 'required|file|extensions:xlsx,csv|max:5120']);
        $students = $data['type'] === 'students';
        abort_unless(RolePermission::allows('admin', $students ? 'users' : 'companies', 'create'), 403);
        $fields = self::FIELDS[$data['type']];
        $file = $data['sheet'];
        $xlsx = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        $reader = $xlsx ? new XLSX\Reader : new CSV\Reader;
        $rows = [];
        $invalid = fn ($message) => throw ValidationException::withMessages(['sheet' => $message]);
        try {
            if ($xlsx) {
                $zip = new \ZipArchive;
                if ($zip->open($file->path()) !== true) {
                    $invalid(__('Invalid workbook.'));
                }
                $size = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $size += $zip->statIndex($i)['size'];
                }
                $zip->close();
                if ($size > 30000000) {
                    $invalid(__('Workbook too large.'));
                }
            }
            $reader->open($file->path());
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = array_map(fn ($cell) => trim((string) $cell), $row->toArray());
                    if ($line === 1) {
                        if (array_map('strtolower', $cells) !== $fields) {
                            $invalid(__('Expected columns').' · '.implode(', ', $fields));
                        }

                        continue;
                    }
                    if (! array_filter($cells, 'strlen')) {
                        continue;
                    }
                    if (count($rows) >= 500 || count($cells) > count($fields)) {
                        $invalid(__('Up to 500 rows. Use the template.'));
                    }
                    $rows[] = array_combine($fields, array_map(fn ($value) => $value === '' ? null : $value, array_pad($cells, count($fields), null)));
                }
                break;
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $invalid(__('Invalid workbook.'));
        } finally {
            $reader->close();
        }
        if (! $rows) {
            $invalid(__('No data.'));
        }
        $rules = ['rows.*.name' => 'required|string|max:180', 'rows.*.phone' => 'nullable|string|max:40'] + ($students ? [
            'rows.*.email' => 'required|email|max:180|distinct:ignore_case|unique:users,email',
            'rows.*.student_id' => 'required|string|max:40|distinct:ignore_case|unique:users,student_id',
            'rows.*.major' => 'nullable|string|max:180',
        ] : [
            'rows.*.industry' => 'required|string|max:120', 'rows.*.address' => 'nullable|string|max:190',
            'rows.*.email' => 'nullable|email|max:180|distinct:ignore_case|unique:companies,email',
        ]);
        Validator::make(compact('rows'), $rules)->validate();
        DB::transaction(function () use ($rows, $students) {
            foreach ($rows as $row) {
                if ($students) {
                    User::create($row + ['password' => Str::random(40), 'role' => 'intern', 'status' => 'pending']);
                } else {
                    Company::create($row + ['status' => 'pending']);
                }
            }
        });

        return back()->with('success', __('Imported').' · '.count($rows));
    }
}
