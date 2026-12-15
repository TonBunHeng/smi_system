<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

/** Direct messages between users who work together (shared by the portal and the mobile API). */
class ChatController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $unread = Message::where('to_user_id', $me->id)->whereNull('read_at')->groupBy('from_user_id')
            ->selectRaw('from_user_id, count(*) as total')->pluck('total', 'from_user_id');
        $contacts = $me->messageContacts()->orderBy('name')->get(['id', 'name', 'role'])
            ->each(fn ($c) => $c->setAttribute('unread', (int) ($unread[$c->id] ?? 0)));
        if ($request->is('api/*')) {
            return response()->json(['items' => $contacts]);
        }
        $selected = $contacts->firstWhere('id', $request->integer('contact'))
            ?? $contacts->firstWhere('unread', '>', 0) ?? $contacts->first();
        if ($selected?->unread) {
            $this->markRead($me, $selected);
            $selected->setAttribute('unread', 0);
        }

        return view('portal.messages', compact('contacts', 'selected'));
    }

    public function feed(Request $request, User $contact)
    {
        $me = $request->user();
        abort_unless($me->messageContacts()->whereKey($contact->id)->exists(), 403);
        $ids = [$me->id, $contact->id];
        $query = Message::whereIn('from_user_id', $ids)->whereIn('to_user_id', $ids);
        $after = $request->integer('after');
        $rows = $after ? $query->where('id', '>', $after)->orderBy('id')->limit(100)->get() : $query->latest('id')->limit(100)->get()->reverse()->values();
        $this->markRead($me, $contact);

        return response()->json(['items' => $rows->map(fn ($m) => ['id' => $m->id, 'mine' => $m->from_user_id === $me->id, 'body' => $m->body,
            'time' => $m->created_at->timezone(config('iis.timezone'))->format('d M H:i')])])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['body' => 'required|string|max:2000', 'to_user_id' => 'nullable|integer']);
        $user = $request->user();
        $recipient = $user->messageContacts()->when(isset($data['to_user_id']), fn ($q) => $q->whereKey($data['to_user_id']), fn ($q) => $q->administrators())->first();
        abort_unless($recipient, 403);
        $message = Message::create(['from_user_id' => $user->id, 'body' => $data['body'], 'to_user_id' => $recipient->id]);

        return response()->json(['message' => 'ok', 'id' => $message->id], 201);
    }

    /** Opening a conversation marks what the contact sent as read. */
    private function markRead(User $me, User $contact): void
    {
        Message::where('from_user_id', $contact->id)->where('to_user_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
