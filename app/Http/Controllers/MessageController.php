<?php

// namespace App\Http\Controllers;

// use App\Models\Message;
// use App\Models\User;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use App\Events\MessageSent;

// class MessageController extends Controller
// {
//     public function fetchMessages(Request $request)
// {
//     $userId = Auth::id();   // keep integer id
//     // $receiverId = 3;
//     $receiverId = $request->query('receiver_id');

//     if (!$userId || !$receiverId) {
//         return response()->json(['messages' => []]);
//     }

//     $messages = Message::where(function($query) use ($userId, $receiverId) {
//             $query->where('sender_id', $userId)
//                   ->where('receiver_id', $receiverId);
//         })
//         ->orWhere(function($query) use ($userId, $receiverId) {
//             $query->where('sender_id', $receiverId)
//                   ->where('receiver_id', $userId);
//         })
//         ->orderBy('created_at', 'asc')
//         ->get();

//     return response()->json(['messages' => $messages]);
// }


//     // public function sendMessage(Request $request)
//     // {
//     //     $userId = session('LoggedUserInfo');
//     //     $receiverId = $request->receiver_id;

//     //     $user=User::find($userId);
        
//     //     $message = $request->message;
//     //     $chat = Message::create([
//     //         'sender_id'=>$userId,
//     //         'receiver_id'=>$receiverId,
//     //         'message'=>$message,
//     //     ]);
//     //     event(new MessageSent($message));

//     //     return response()->json(['success'=>true ,'message'=>'Message Send Successfully']);
//     // }


//     public function sendMessage(Request $request)
// {
//     $userId = session('LoggedUserInfo'); // or auth()->id()
//     $receiverId = $request->receiver_id;
//     $messageText = $request->message;

//     // Save message
//     $chat = Message::create([
//         'sender_id'   => $userId,
//         'receiver_id' => $receiverId,
//         'message'     => $messageText,
//     ]);

//     $sender = User::find($userId);

//     // Trigger real-time event
//     event(new MessageSent($messageText, $sender, $receiverId));

//     return response()->json([
//         'success' => true,
//         'message' => 'Message sent successfully',
//         'data'    => $chat
//     ]);
// }
// }


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Message;
use App\Models\User;
use App\Events\MessageSent;

class MessageController extends Controller
{
    public function fetchMessages(Request $request)
    {
        $userId = Auth::id();
        $receiverId = $request->query('receiver_id');

        if (!$userId || !$receiverId) {
            return response()->json(['messages' => []]);
        }

        $messages = Message::where(function($q) use ($userId, $receiverId) {
                $q->where('sender_id', $userId)->where('receiver_id', $receiverId);
            })
            ->orWhere(function($q) use ($userId, $receiverId) {
                $q->where('sender_id', $receiverId)->where('receiver_id', $userId);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json(['messages' => $messages]);
    }

    public function sendMessage(Request $request)
    {
        $userId = Auth::id();
        $receiverId = $request->receiver_id;
        $messageText = $request->message;

        $chat = Message::create([
            'sender_id'   => $userId,
            'receiver_id' => $receiverId,
            'message'     => $messageText,
        ]);

        $sender = User::find($userId);

        event(new MessageSent($messageText, $sender, $receiverId));

        return response()->json([
            'success' => true,
            'message' => 'Message sent successfully',
            'data'    => $chat
        ]);
    }
}

