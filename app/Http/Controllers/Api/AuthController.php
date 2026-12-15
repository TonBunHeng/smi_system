<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{AppNotification,User};
use Illuminate\Http\{JsonResponse,Request};
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** Login with email OR student ID. Only active interns may use the app. */
    public function login(Request $r): JsonResponse
    {
        $d = $r->validate(['login' => 'required|string', 'password' => 'required|string', 'device_name' => 'nullable|string|max:60']);
        $u = User::where('email', $d['login'])->orWhere('student_id', $d['login'])->first();
        if (!$u || !Hash::check($d['password'], $u->password)) return response()->json(['message' => 'អ៊ីមែល/លេខសម្គាល់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ'], 422);
        if ($u->role !== 'intern') return response()->json(['message' => 'កម្មវិធីនេះសម្រាប់និស្សិត (Intern) ប៉ុណ្ណោះ'], 403);
        if ($u->status === 'pending') return response()->json(['message' => 'គណនីរបស់អ្នកកំពុងរង់ចាំការអនុម័តពី Admin'], 403);
        if ($u->status !== 'active') return response()->json(['message' => 'គណនីរបស់អ្នកមិនទាន់អាចប្រើបាន សូមទាក់ទង Admin'], 403);
        $u->update(['last_login_at' => now()]);
        return response()->json(['token' => $u->createToken($d['device_name'] ?? 'android')->plainTextToken,
            'user' => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'student_id' => $u->student_id]]);
    }

    /** New accounts start as "pending" and appear in Admin → ការចុះឈ្មោះ → រង់ចាំអនុម័ត. */
    public function register(Request $r): JsonResponse
    {
        $d = $r->validate(['name' => 'required|string|max:180', 'email' => 'required|email|unique:users,email',
            'student_id' => 'nullable|string|max:40|unique:users,student_id', 'password' => 'required|string|min:8|confirmed']);
        $u = User::create($d + ['role' => 'intern', 'status' => 'pending']);
        AppNotification::notify('registration', $u->name . ' បានដាក់ពាក្យសុំចុះឈ្មោះ');
        return response()->json(['message' => 'ការចុះឈ្មោះបានជោគជ័យ សូមរង់ចាំ Admin អនុម័តគណនី'], 201);
    }

    public function logout(Request $r): JsonResponse
    {
        $r->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'ok']);
    }
}
