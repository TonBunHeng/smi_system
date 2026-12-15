<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    private function contacts(User $user)
    {
        $query = User::where('status', 'active')->whereKeyNot($user->id);
        if ($user->role !== 'admin') {
            $peers = Registration::visibleTo($user)->select($user->role === 'intern' ? 'supervisor_id' : 'intern_id');
            $query->where(fn ($q) => $q->where('role', 'admin')->orWhereIn('id', $peers));
        }

        return $query->orderBy('name');
    }

    public function index(Request $request)
    {
        $contacts = $this->contacts($request->user())->get(['id', 'name', 'role']);
        if ($request->is('api/*')) {
            return response()->json(['items' => $contacts]);
        }
        $selected = $contacts->firstWhere('id', $request->integer('contact')) ?? $contacts->first();

        return view('portal.messages', compact('contacts', 'selected'));
    }

    public function feed(Request $request, User $contact)
    {
        $me = $request->user();
        abort_unless($this->contacts($me)->whereKey($contact->id)->exists(), 403);
        $ids = [$me->id, $contact->id];
        $query = Message::whereIn('from_user_id', $ids)->whereIn('to_user_id', $ids);
        $after = $request->integer('after');
        $rows = $after ? $query->where('id', '>', $after)->orderBy('id')->limit(100)->get() : $query->latest('id')->limit(100)->get()->reverse()->values();

        return response()->json(['items' => $rows->map(fn ($m) => ['id' => $m->id, 'mine' => $m->from_user_id === $me->id, 'body' => $m->body,
            'time' => $m->created_at->timezone(config('iis.timezone'))->format('d M H:i')])])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['body' => 'required|string|max:2000', 'to_user_id' => 'nullable|integer']);
        $user = $request->user();
        $recipient = $this->contacts($user)->when(isset($data['to_user_id']), fn ($q) => $q->whereKey($data['to_user_id']), fn ($q) => $q->where('role', 'admin'))->first();
        abort_unless($recipient, 403);
        $message = Message::create(['from_user_id' => $user->id, 'body' => $data['body'], 'to_user_id' => $recipient->id]);

        return response()->json(['message' => 'ok', 'id' => $message->id], 201);
    }
}
