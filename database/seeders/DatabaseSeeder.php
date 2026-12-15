<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Cohort;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\Message;
use App\Models\Program;
use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo accounts and sample records in production.');

            return;
        }

        DB::transaction(function () {
            $this->call(StarterSeeder::class);
            $this->populate();
        });
    }

    private function populate(): void
    {
        $intern = User::where('email', 'intern@example.com')->where('role', 'intern')->firstOrFail();
        $supervisor = User::where('email', 'supervisor@example.com')->where('role', 'supervisor')->firstOrFail();
        $mentors = [$supervisor];
        foreach (['sophea' => 'Chan Sophea', 'vicheka' => 'Sok Vicheka'] as $key => $name) {
            $mentors[] = User::firstOrCreate(['email' => "demo.$key@example.com"], [
                'name' => $name, 'role' => 'supervisor', 'status' => 'active', 'password' => 'password',
            ]);
        }

        // Anchor the examples to their first run, even across academic years.
        $today = CarbonImmutable::instance($mentors[1]->created_at)->timezone('Asia/Phnom_Penh')->startOfDay();
        $year = $today->month >= 10 ? $today->year : $today->year - 1;
        $groups = [];
        foreach ([
            ['IT', 'Software Engineering', 'A'],
            ['Design', 'Digital Media', 'B'],
            ['Business', 'Marketing', 'C'],
            ['Finance', 'Accounting', 'D'],
        ] as [$department, $major, $batch]) {
            foreach ([$year - 1, $year] as $start) {
                $groups[$start][] = Cohort::firstOrCreate([
                    'academic_year' => $start.'-'.($start + 1), 'semester' => $start === $year ? '1' : '2',
                    'department' => $department, 'major' => $major, 'batch' => $batch,
                ]);
            }
        }

        $companies = [];
        foreach ([
            ['Mekong Cloud Studio', 'Software', 'Phnom Penh', 'active'],
            ['Lotus Creative Lab', 'Design', 'Siem Reap', 'active'],
            ['Tonle Market Works', 'Retail', 'Battambang', 'active'],
            ['Bayon Ledger Services', 'Accounting', 'Phnom Penh', 'active'],
            ['Kampot Learning Hub', 'Education', 'Kampot', 'pending'],
            ['Palm Coast Travel', 'Tourism', 'Kep', 'inactive'],
        ] as $i => [$name, $industry, $address, $status]) {
            $companies[] = Company::firstOrCreate(['email' => "demo.company$i@example.com"],
                compact('name', 'industry', 'address', 'status') + ['max_interns' => 15]);
        }

        $students = [$intern];
        foreach (['Chea Dara', 'Kim Sreynich', 'Heng Visal', 'Sok Bopha', 'Chhay Rith', 'Ly Mony',
            'Keo Sreyneang', 'Chan Piseth', 'Pich Lida', 'Meas Vannak', 'Lim Davy', 'Seng Ratana',
            'Kong Sopheak', 'Yim Chenda', 'Phan Makara'] as $i => $name) {
            $id = sprintf('DEMO%03d', $i + 1);
            $students[] = User::firstOrCreate(['email' => strtolower($id).'@example.com'], [
                'name' => $name, 'student_id' => $id, 'major' => $groups[$year][$i % 4]->major,
                'role' => 'intern', 'password' => 'password',
                'status' => match ($i) {
                    12, 13 => 'pending', 14 => 'rejected', default => 'active'
                },
                'created_at' => $today->subMonthsNoOverflow($i < 12 ? 7 : 0)->utc(),
            ]);
        }

        foreach ([
            ['Backend Developer', 90, 5, 'Build and test the student services API.'],
            ['Product Designer', 65, 21, 'Prototype an accessible mobile enrollment form.'],
            ['Digital Marketing Assistant', 40, 45, 'Plan a campaign and compare weekly engagement.'],
            ['Accounts Assistant', 21, 60, 'Reconcile invoices and prepare monthly summaries.'],
        ] as $i => [$title, $days, $remaining, $description]) {
            $company = $companies[$i];
            $group = $groups[$year][$i];
            $program = $this->program($company, $group, $title, $description, 'open', $today->subDays($days), $today->addDays($remaining));
            foreach ([$i + 1, $i + 5] as $index) {
                $this->placement($students[$index], $mentors[$i % 3], $program, $group, 'approved', $today, $index);
            }

            $past = $groups[$year - 1][$i];
            $start = $today->subMonthsNoOverflow(6 - $i);
            $closed = $this->program($company, $past, $title.' Practicum', $description, 'closed', $start, $start->addDays(55));
            $this->placement($i === 0 ? $intern : $students[$i + 9], $mentors[$i % 3], $closed, $past, 'completed', $today, $i);
            $this->placement($students[$i + 9], null, $program, $group, $i === 3 ? 'rejected' : 'pending', $today, $i);
        }
        $this->program($companies[0], $groups[$year][0], 'Quality Assurance Trainee', 'Write regression tests for student onboarding.',
            'draft', $today->addMonthNoOverflow(), $today->addMonthsNoOverflow(4));

        $starter = Registration::where('intern_id', $intern->id)->where('supervisor_id', $supervisor->id)
            ->active()->whereHas('program', fn ($q) => $q->where('title', 'Frontend Developer Intern'))->first();
        if ($starter) {
            $this->calendar($starter, $today, 0);
            $this->conversation($intern, $supervisor);
        }
        AppNotification::firstOrCreate(['key' => 'seed:applications'], ['type' => 'registration', 'title' => 'Demo · Student applications ready for review']);
    }

    private function program(Company $company, Cohort $group, string $title, string $description, string $status, CarbonImmutable $start, CarbonImmutable $end): Program
    {
        return Program::firstOrCreate(['company_id' => $company->id, 'title' => $title], [
            'department' => $group->department, 'description' => $description, 'slots' => 6, 'status' => $status,
            'employment_type' => $group->department === 'Design' ? 'part_time' : 'full_time',
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'created_at' => $start->subWeeks(2)->utc()->min(now()),
        ]);
    }

    private function placement(User $student, ?User $supervisor, Program $program, Cohort $cohort, string $status, CarbonImmutable $today, int $index): void
    {
        $completed = $status === 'completed';
        $start = CarbonImmutable::parse($program->start_date, $today->timezone);
        $end = $completed ? CarbonImmutable::parse($program->end_date, $today->timezone) : $today;
        $applied = $supervisor ? $start->subDays(3) : $today->subDays(1 + $index);
        $reviewed = $supervisor || $status === 'rejected' ? $applied->addDay()->setTime(9, 0)->utc() : null;
        $finished = $completed ? $end->setTime(17, 0)->utc() : null;
        // Placements with a supervisor and attendance are running ("in progress") until they are completed.
        $placement = Registration::firstOrCreate(['intern_id' => $student->id, 'program_id' => $program->id], [
            'cohort_id' => $cohort->id, 'supervisor_id' => $supervisor?->id, 'status' => $status === 'approved' && $supervisor ? 'in_progress' : $status,
            'applied_at' => $applied->toDateString(), 'created_at' => $applied->setTime(10, 0)->utc(),
            'reviewed_at' => $reviewed, 'completed_at' => $finished, 'verified_at' => $finished,
        ]);
        // Never regenerate history after someone edits or completes a demo placement.
        if (! $placement->wasRecentlyCreated || ! $supervisor) {
            return;
        }
        SupervisorAssignment::create(['registration_id' => $placement->id, 'supervisor_id' => $supervisor->id, 'assigned_at' => $reviewed, 'ended_at' => $finished]);

        foreach (range($completed ? 10 : 5, 1) as $day) {
            $date = $end->subWeekdays($day);
            $placement->attendance()->create([
                'work_date' => $date->toDateString(), 'method' => $day % 2 ? 'qr' : 'manual',
                'checked_in' => $date->setTime(8, 30)->utc(), 'checked_out' => $date->setTime(15 + $index % 3, 30)->utc(),
            ]);
        }
        $placement->update(['started_at' => $placement->attendance()->min('checked_in')]);
        $review = $completed ? 'approved' : ['approved', 'pending', 'rejected', 'draft'][$index % 4];
        $placement->reports()->create([
            'intern_id' => $student->id, 'company_id' => $program->company_id, 'type' => $completed ? 'final' : 'weekly',
            'title' => ($completed ? 'Final portfolio' : 'Weekly progress').' · '.$program->title,
            'notes' => match ($cohort->department) {
                'IT' => 'I added input validation to the student API and wrote tests for missing fields.',
                'Design' => 'I tested the enrollment form on a phone and simplified the first step.',
                'Business' => 'I compared two campaign messages and prepared the engagement summary.',
                'Finance' => 'I reconciled the invoice list and flagged two entries for review.',
            },
            'week_number' => $completed ? null : 1, 'period_start' => $end->subDays(7), 'period_end' => $end->subDay(),
            'status' => $review, 'submitted_at' => $review === 'draft' ? null : $end->subDay()->setTime(16, 0)->utc(),
            'feedback' => match ($review) {
                'approved' => 'Clear results and documentation.', 'rejected' => 'Please add the weekly results and resubmit.', default => null
            },
        ]);

        if (! $completed) {
            $this->calendar($placement, $today, $index);
            if ($index === 1) {
                $this->document($placement);
            }
            if ($index <= 4) {
                return;
            }
        }
        $evaluation = Evaluation::create([
            'registration_id' => $placement->id, 'intern_id' => $student->id, 'supervisor_id' => $supervisor->id,
            'technical' => 3.5 + ($index % 4) * 0.5, 'communication' => 4 + ($index % 3) * 0.5, 'professionalism' => 4.5,
            'evaluated_at' => $end->toDateString(), 'notes' => 'Good teamwork. Keep documenting decisions and asking for feedback.',
        ]);
        if ($completed) {
            $certificate = Certificate::create([
                'registration_id' => $placement->id, 'serial' => (string) Str::uuid(), 'created_at' => $placement->completed_at,
                'details' => ['intern' => $student->name, 'supervisor' => $supervisor->name, 'program' => $program->title,
                    'company' => $program->company->name, 'cohort' => $cohort->label, 'grade' => $evaluation->grade,
                    'hours' => $placement->attendance->sum('hours')],
            ]);
            Activity::create(['actor_id' => null, 'action' => 'demo.seeded', 'subject' => 'Certificate',
                'reference' => (string) $certificate->id, 'created_at' => now()]);
            $this->document($placement);
        }
    }

    private function calendar(Registration $placement, CarbonImmutable $today, int $index): void
    {
        foreach (['meeting' => 'Progress check-in', 'deadline' => 'Weekly report due'] as $kind => $title) {
            $meeting = $kind === 'meeting';
            $time = $today->addDays(($meeting ? 1 : 3) + $index % 2)->setTime($meeting ? 9 + intdiv($index, 2) : 17, 0)->utc();
            $placement->meetings()->firstOrCreate(['title' => $title, 'kind' => $kind], [
                'intern_id' => $placement->intern_id, 'supervisor_id' => $placement->supervisor_id,
                'topic' => $meeting ? 'Discuss project milestones and blockers' : 'Submit a summary of this week’s work.',
                'starts_at' => $time, 'ends_at' => $meeting ? $time->addMinutes(30) : null,
            ]);
        }
    }

    private function conversation(User $intern, User $supervisor): void
    {
        foreach ([[$supervisor, $intern, 'Please bring your prototype to our next progress check-in.'],
            [$intern, $supervisor, 'I will bring the mobile layout and my testing notes.']] as [$from, $to, $body]) {
            Message::firstOrCreate(['from_user_id' => $from->id, 'to_user_id' => $to->id, 'body' => $body]);
            AppNotification::firstOrCreate(['key' => 'seed:message:'.$to->id], [
                'user_id' => $to->id, 'type' => 'info', 'title' => 'Demo · Message from '.$from->name,
            ]);
        }
    }

    private function document(Registration $placement): void
    {
        $path = "documents/demo/{$placement->id}/handover.docx";
        $disk = Storage::disk('local');
        if (! $disk->exists($path) && ! $disk->put($path, file_get_contents(database_path('seeders/files/handover.docx')))) {
            throw new RuntimeException('Cannot save the demo handover document.');
        }
        $placement->documents()->create(['uploaded_by' => $placement->intern_id, 'kind' => 'other',
            'name' => 'Internship handover checklist.docx', 'path' => $path]);
    }
}
