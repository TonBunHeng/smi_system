<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Company;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StarterSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'System Admin', 'password' => 'password', 'role' => 'super_admin', 'status' => 'active']);
        $intern = User::firstOrCreate(['email' => 'intern@example.com'], ['name' => 'Demo Intern', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        $super = User::firstOrCreate(['email' => 'supervisor@example.com'], ['name' => 'Demo Supervisor', 'password' => 'password', 'role' => 'supervisor', 'status' => 'active']);
        User::firstOrCreate(['email' => 'officer@example.com'], ['name' => 'Internship Officer', 'password' => 'password', 'role' => 'admin', 'status' => 'active']);
        $co = Company::firstOrCreate(['name' => 'ABC Tech Co., Ltd'], ['industry' => 'IT', 'contact_name' => 'HR Team', 'email' => 'contact@abctech.com', 'phone' => '012 345 678', 'address' => 'Phnom Penh', 'status' => 'active']);
        $p = Program::firstOrCreate(['company_id' => $co->id, 'title' => 'Frontend Developer Intern'], ['department' => 'IT', 'description' => 'Frontend internship program', 'slots' => 12, 'start_date' => now()->toDateString(), 'end_date' => now()->addMonths(3)->toDateString(), 'status' => 'open']);
        $placement = Registration::firstOrCreate(['program_id' => $p->id, 'intern_id' => $intern->id], ['supervisor_id' => $super->id, 'status' => 'assigned', 'applied_at' => now()->toDateString(), 'reviewed_at' => now()]);
        SupervisorAssignment::firstOrCreate(['registration_id' => $placement->id, 'supervisor_id' => $super->id], ['assigned_at' => now()]);
        Report::firstOrCreate(['intern_id' => $intern->id, 'title' => 'របាយការណ៍សប្តាហ៍ទី ៣'], ['registration_id' => $placement->id, 'company_id' => $co->id, 'status' => 'pending', 'submitted_at' => now()->subHours(2)]);
        Report::firstOrCreate(['intern_id' => $intern->id, 'title' => 'របាយការណ៍ចុងក្រោយ'], ['registration_id' => $placement->id, 'type' => 'final', 'company_id' => $co->id, 'status' => 'approved', 'submitted_at' => now()->subDay()]);
        AppNotification::notify('registration', 'Demo Intern បានដាក់ពាក្យសុំចុះឈ្មោះ', null, 'seed:reg');
        AppNotification::notify('company', 'ក្រុមហ៊ុន ABC Tech Co., Ltd ចូលជាដៃគូ', null, 'seed:company');
    }
}
