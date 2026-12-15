<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\{User,Company,Program,Registration};
class DatabaseSeeder extends Seeder { public function run(): void {
 $admin=User::firstOrCreate(['email'=>'admin@example.com'],['name'=>'System Admin','password'=>Hash::make('password'),'role'=>'admin','status'=>'active']);
 $intern=User::firstOrCreate(['email'=>'intern@example.com'],['name'=>'Demo Intern','password'=>Hash::make('password'),'role'=>'intern','status'=>'active']);
 $super=User::firstOrCreate(['email'=>'supervisor@example.com'],['name'=>'Demo Supervisor','password'=>Hash::make('password'),'role'=>'supervisor','status'=>'active']);
 $co=Company::firstOrCreate(['name'=>'ABC Tech Co., Ltd'],['industry'=>'IT','contact_name'=>'HR Team','email'=>'contact@abctech.com','phone'=>'012 345 678','address'=>'Phnom Penh','status'=>'active']);
 $p=Program::firstOrCreate(['company_id'=>$co->id,'title'=>'Frontend Developer Intern'],['department'=>'IT','description'=>'Frontend internship program','slots'=>12,'start_date'=>now()->toDateString(),'end_date'=>now()->addMonths(3)->toDateString(),'status'=>'open']);
 Registration::firstOrCreate(['program_id'=>$p->id,'intern_id'=>$intern->id],['supervisor_id'=>$super->id,'status'=>'approved','applied_at'=>now()->toDateString()]);
 \App\Models\Report::firstOrCreate(['intern_id'=>$intern->id,'title'=>'របាយការណ៍សប្តាហ៍ទី ៣'],['company_id'=>$co->id,'status'=>'pending','submitted_at'=>now()->subHours(2)]);
 \App\Models\Report::firstOrCreate(['intern_id'=>$intern->id,'title'=>'របាយការណ៍ចុងក្រោយ'],['company_id'=>$co->id,'status'=>'approved','submitted_at'=>now()->subDay()]);
 \App\Models\AppNotification::notify('registration','Demo Intern បានដាក់ពាក្យសុំចុះឈ្មោះ',null,'seed:reg');
 \App\Models\AppNotification::notify('company','ក្រុមហ៊ុន ABC Tech Co., Ltd ចូលជាដៃគូ',null,'seed:company');
 $intern->update(['student_id'=>'S1001','major'=>'Computer Science (Year 4)','birth_date'=>'2003-04-15','location'=>'ភ្នំពេញ, កម្ពុជា','phone'=>'012 345 678','name'=>'សុខ កុសល / Sok Kosal']);
 \App\Models\Meeting::firstOrCreate(['intern_id'=>$intern->id,'title'=>'ជួប Supervisor របស់សហគ្រាស'],['supervisor_id'=>$super->id,'topic'=>'ពិនិត្យការងារ និងវាយតម្លៃប្រចាំខែ','starts_at'=>now()->addDays(3)->setTime(9,0),'ends_at'=>now()->addDays(3)->setTime(10,30)]);
 \App\Models\Evaluation::firstOrCreate(['intern_id'=>$intern->id],['supervisor_id'=>$super->id,'professionalism'=>4.8,'communication'=>4.6,'evaluated_at'=>now()->toDateString()]);
 \App\Models\AppNotification::firstOrCreate(['key'=>'seed:intern-welcome'],['user_id'=>$intern->id,'type'=>'info','title'=>'សូមស្វាគមន៍មកកាន់ Smart Internship']);
 } }
