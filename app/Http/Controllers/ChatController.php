<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Message;
use App\Events\MessageSent;
use App\Events\MessageDeleted;
use App\Events\ChatCleared;
use Illuminate\Support\Facades\Storage;



class ChatController extends Controller
{
    public function show(User $user)
    {
        return view('chat', compact('user'));
    }

    public function webFetchUser(Request $request)
{
    $currentUser = auth()->user();

    if ($currentUser->role === 'student') {
        $users = User::where('role', 'teacher')
                     ->where('id', '!=', $currentUser->id)
                     ->get();
    } else {
        $users = User::where('role', 'student')
                     ->where('id', '!=', $currentUser->id)
                     ->get();
    }

    // 🔹 Otherwise return Blade view (web)
    return view('dashboard', compact('users'));
}

public function fetchUser(Request $request)
{
    $currentUser = auth()->user();

    if ($currentUser->role === 'student') {
        $users = User::where('role', 'teacher')
                     ->where('id', '!=', $currentUser->id)
                     ->get();
    } else {
        $users = User::where('role', 'student')
                     ->where('id', '!=', $currentUser->id)
                     ->get();
    }

        return response()->json([
            'status' => 'success',
            'data'   => $users,
        ]);
}

    // public function getMessage(User $user)
    // {
    //     return Message::query()
    //         ->where(function ($query) use ($user) {
    //             $query->where('sender_id', auth()->id())
    //                 ->where('receiver_id', $user->id);
    //         })
    //         ->orWhere(function ($query) use ($user) {
    //             $query->where('sender_id', $user->id)
    //                 ->where('receiver_id', auth()->id());
    //         })
    //         ->with(['sender', 'receiver'])
    //         ->orderBy('created_at', 'asc')
    //         ->get();
    // }

    // public function sendMessage(User $user)
    // {
    //     $message = Message::create([
    //         'sender_id'   => auth()->id(),
    //         'receiver_id' => $user->id,
    //         'text'        => request('message'),
    //     ]);

    //     // ✅ Correct way to broadcast event
    //     broadcast(new MessageSent($message))->toOthers();

    //     return response()->json($message);
    // }

//     public function sendMessage(User $user, Request $request)
// {
//     $data = [
//         'sender_id'   => auth()->id(),
//         'receiver_id' => $user->id,
//         'text'        => $request->message,
//     ];

//     // Handle file upload
//     if ($request->hasFile('file')) {
//         $path = $request->file('file')->store('chat_files', 'public');
//         $data['file_path'] = $path;
//     }

//     $message = Message::create($data);

//     broadcast(new MessageSent($message))->toOthers();

//     return response()->json($message);
// }

public function getMessage(User $user)
    {
        try {
            $authId = auth()->id();

            $messages = Message::where(function ($q) use ($authId, $user) {
                    $q->where('sender_id', $authId)
                      ->where('receiver_id', $user->id);
                })
                ->orWhere(function ($q) use ($authId, $user) {
                    $q->where('sender_id', $user->id)
                      ->where('receiver_id', $authId);
                })
                ->with(['sender', 'receiver'])
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json($messages);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

public function sendMessage(User $user, Request $request)
{
    try {
        \Log::info('Incoming sendMessage request', [
    'all' => $request->all(),
    'files' => $request->allFiles(),
    'user_id' => $user->id,
    'auth_id' => auth()->id(),
]);

        // validate input
        $request->validate([
            'message' => 'nullable|string',
            'file'    => 'nullable|file|max:2048',
        ]);

        $data = [
            'sender_id'   => auth()->id(),
            'receiver_id' => $user->id,
            'message'        => $request->input('message'), // ✅ using text column
            'file_path'   => null,
            'file_name'   => null,
            'file_type'   => null,
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('chat_files', 'public');
            $data['file_path'] = $path;
            $data['file_name'] = $file->getClientOriginalName();
            $data['file_type'] = $file->getClientMimeType();
        }

        if (empty($data['message']) && empty($data['file_path'])) {
            return response()->json(['error' => 'Message cannot be empty'], 422);
        }
        \Log::info('Prepared message data', $data);

        // Save to DB
        $message = Message::create($data);
        \Log::info('Message created', $message->toArray());

        broadcast(new MessageSent($message))->toOthers();

        return response()->json($message);

    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
}





public function destroy(Message $message)
{
    if ($message->sender_id !== auth()->id()) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $receiverId = $message->receiver_id;
    $messageId = $message->id;

    if (!empty($message->file_path) && Storage::disk('public')->exists($message->file_path)) {
        Storage::disk('public')->delete($message->file_path);
    }

    $message->delete();

    broadcast(new MessageDeleted($messageId, $receiverId))->toOthers();

    return response()->json(['success' => true]);
}



public function clearChat(User $user)
{
    try {
        // Get all messages between logged-in user and target user
        $messages = Message::where(function ($q) use ($user) {
            $q->where('sender_id', auth()->id())
              ->where('receiver_id', $user->id);
        })->orWhere(function ($q) use ($user) {
            $q->where('sender_id', $user->id)
              ->where('receiver_id', auth()->id());
        })->get();

        foreach ($messages as $msg) {
            // ✅ Case 2 & 3: delete file if it exists
           if (!empty($msg->file_path) && Storage::disk('public')->exists($msg->file_path)) {
        Storage::disk('public')->delete($msg->file_path);
    }

            // ✅ Case 1, 2, 3: delete message record
            $msg->delete();
        }
        broadcast(new ChatCleared(auth()->id(), $user->id))->toOthers();
        return response()->json(['success' => true, 'message' => 'Chat cleared successfully']);

    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage()
        ], 500);
    }
}



}
