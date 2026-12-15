<?php

namespace App\Http\Controllers;

use App\Models\Company;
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

    private const LABELS = ['name' => 'Name', 'email' => 'Email', 'student_id' => 'Student ID', 'major' => 'Major', 'phone' => 'Phone', 'industry' => 'Industry', 'address' => 'Address'];

    /** Columns that must have a value, per import type. */
    private const REQUIRED = ['students' => ['name', 'email', 'student_id'], 'companies' => ['name', 'industry']];

    /** Most row errors listed back to the user; the rest are counted. */
    private const MAX_ERRORS = 10;

    public function index()
    {
        return view('portal.imports', ['fields' => self::FIELDS, 'required' => self::REQUIRED,
            'can' => ['students' => request()->user()->hasPermission('users', 'create'), 'companies' => request()->user()->hasPermission('companies', 'create')]]);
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
        abort_unless($request->user()->hasPermission($students ? 'users' : 'companies', 'create'), 403);
        $fields = self::FIELDS[$data['type']];
        $file = $data['sheet'];
        $xlsx = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        // Keep empty rows so row numbers in error messages match the spreadsheet.
        $options = $xlsx ? new XLSX\Options : new CSV\Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = $xlsx ? new XLSX\Reader($options) : new CSV\Reader($options);
        $rows = [];
        $lines = [];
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
                            $invalid(__('The first row must be exactly: :columns', ['columns' => implode(', ', $fields)]));
                        }

                        continue;
                    }
                    if (! array_filter($cells, 'strlen')) {
                        continue;
                    }
                    if (count($rows) >= 500 || count($cells) > count($fields)) {
                        $invalid(__('Use at most 500 rows and only the template columns.'));
                    }
                    $lines[] = $line;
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
            $invalid(__('The file has no data rows.'));
        }
        $rules = ['rows.*.name' => 'required|string|max:180', 'rows.*.phone' => 'nullable|string|max:40'] + ($students ? [
            'rows.*.email' => 'required|email|max:180|distinct:ignore_case|unique:users,email',
            'rows.*.student_id' => 'required|string|max:40|distinct:ignore_case|unique:users,student_id',
            'rows.*.major' => 'nullable|string|max:180',
        ] : [
            'rows.*.industry' => 'required|string|max:120', 'rows.*.address' => 'nullable|string|max:190',
            'rows.*.email' => 'nullable|email|max:180|distinct:ignore_case|unique:companies,email',
        ]);
        // Validation messages are English until Khmer validation messages exist, so column names stay English too.
        $names = collect($fields)->mapWithKeys(fn ($field) => ['rows.*.'.$field => self::LABELS[$field]])->all();
        $validator = Validator::make(compact('rows'), $rules, [], $names);
        if ($validator->fails()) {
            // Report problems by spreadsheet row (the header is row 1) so they can be found in the file.
            $messages = collect($validator->errors()->messages())->flatMap(function ($list, $key) use ($lines) {
                $row = $lines[(int) explode('.', $key)[1]] ?? null;

                return collect($list)->map(fn ($message) => __('Row :row: :message', ['row' => $row, 'message' => $message]));
            })->values();
            $shown = $messages->take(self::MAX_ERRORS);
            if ($messages->count() > self::MAX_ERRORS) {
                $shown->push(__('… and :count more problems.', ['count' => $messages->count() - self::MAX_ERRORS]));
            }
            throw ValidationException::withMessages(['sheet' => $shown->all()]);
        }
        DB::transaction(function () use ($rows, $students) {
            foreach ($rows as $row) {
                if ($students) {
                    User::create($row + ['password' => Str::random(40), 'role' => 'intern', 'status' => 'pending']);
                } else {
                    Company::create($row + ['status' => 'pending']);
                }
            }
        });

        return back()->with('success', trans_choice($students
            ? ':count student imported. Approve the account under Student Registrations.|:count students imported. Approve the accounts under Student Registrations.'
            : ':count company imported with the status awaiting approval.|:count companies imported with the status awaiting approval.', count($rows), ['count' => count($rows)]));
    }
}
