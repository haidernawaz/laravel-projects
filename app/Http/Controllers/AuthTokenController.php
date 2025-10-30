<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Exports\UsersViewExport;
use Maatwebsite\Excel\Facades\Excel;

class AuthTokenController extends Controller
{
    /**
     * API: Register a user
     */
    // public function register(Request $request) {
    //     $input = $request->validate([
    //         'name'     => 'required',
    //         'email'    => 'required|email|unique:users',
    //         'password' => 'required|min:6',
    //         'role'     => 'required|in:student,teacher'
    //     ]);

    //     $input["password"] = Hash::make($input["password"]);
    //     $user = User::create($input);

    //     $success['token'] = $user->createToken('MyApp')->plainTextToken;
    //     $success['role']  = $user->role;

    //     if ($user->role === 'student') {
    //         Mail::raw(
    //             "A new student registered: Name '{$user->name}' Email '{$user->email}'",
    //             function($message) {
    //                 $message->to('haidernawaz332@gmail.com')
    //                         ->subject('New Student Registered');
    //             }
    //         );
    //     }

    //     return response()->json([
    //         'success' => true,
    //         "result"  => $success,
    //         "msg"     => "User Sign Up Successfully"
    //     ]);
    // }

    /**
     * API: Login
     */
    // public function login(Request $r) {
    //     $r->validate([
    //         'email'    => 'required|email',
    //         'password' => 'required'
    //     ]);

    //     if (!Auth::attempt($r->only('email','password'))) {
    //         return response()->json(['message'=>'Invalid credentials'],401);
    //     }

    //     $user = Auth::user();

    //     $success['token'] = $user->createToken('MyApp')->plainTextToken;
    //     $success['role']  = $user->role;

    //     return response()->json([
    //         'success' => true,
    //         "result"  => $success,
    //         "msg"     => "User Login Successfully"
    //     ]);
    // }


public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|confirmed',
            'role' => 'required|in:student,teacher',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    // public function logout(Request $request)
    // {
    //     $request->user()->currentAccessToken()->delete();
    //     return response()->json(['message' => 'Logged out']);
    // }





    /**
     * Web: Show login form
     */
    public function showLoginForm() {
        return view('login'); // create resources/views/auth/login.blade.php
    }

    /**
     * Web: Handle login form submission
     */


     public function webLogin(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:5|max:12',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            return back()->withInput()->withErrors(['email' => 'Email not found']);
        }


        if (!Auth::attempt($credentials)) {
            return back()->withInput()->withErrors(['password' => 'Incorrect password']);
        }

        // Regenerate session for security
        $request->session()->regenerate();

        // Save custom session data if you still need it
        session([
            'LoggedUserInfo' => $user->id,
            'LoggedUserName' => $user->name,
        ]);

        // Redirect based on role
        if ($user->role === 'teacher') {
            return redirect()->route('dashboard');
        } else {
            return redirect()->route('attendance.report');
        }
    }


    public function dashboard()
    {
        $userId = session('LoggedUserInfo');

        if (!$userId) {
            return redirect()->route('user.login')->with('fail', 'You must be logged in to access the dashboard');
        }

        $LoggedUserInfo = User::find($userId);

        if (!$LoggedUserInfo) {
            return redirect()->route('user.login')->with('fail', 'User not found');
        }

        return view('dashboard', [
            'LoggedUserInfo' => $LoggedUserInfo,
        ]);
    }



    /**
     * Web: Logout
     */
    public function webLogout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }


    public function logout(Request $r) {
        $r->user()->currentAccessToken()->delete();
        return response()->json(['message'=>'Logged out']);
    }
    /**
     * Export all users to Excel
     */
    public function exportAllUsers() {
        return Excel::download(new UsersViewExport, 'all_users.xlsx');
    }

    // import user data in database
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,csv',
        ]);

        Excel::import(new UsersImport, $request->file('file'));

        return redirect()->back()->with('success', 'Users imported successfully.');
    }


    // public function dashboard()
    // {
    //     $userId = session('LoggedUserInfo');
    
    //     // Check if the session has the correct user ID
    //     if (!$userId) {
    //         return redirect('user/login')->with('fail', 'You must be logged in to access the dashboard');
    //     }
    
    //     $LoggedUserInfo = User::find($userId);
    
    //     // Fetch the count of messages for the user
     
    //     // Fetch the messages, ensuring they are ordered by the newest first
        
    
    //     return view('dashboard', [
    //         'LoggedUserInfo' => $LoggedUserInfo,
       
    //     ]);
    // }


    public function chats()
    {
    $userId = Auth::id();
    $LoggedUserInfo = User::find($userId);
    
    if (!$LoggedUserInfo) {
        return redirect('/login')->with('fail', 'You must be logged in to access the dashboard');
    }

    // Fetch users based on the role
    if ($LoggedUserInfo->role == 'teacher') {
        // If user is a seller, fetch all buyers
        $users = User::where('role', 'student')->get();
    } else {
        // If user is a buyer, fetch all sellers
        $users = User::where('role', 'teacher')->get();
    }   
    
    return view('chat', [
        'LoggedUserInfo' => $LoggedUserInfo,
        'users' => $users, // Pass buyers or sellers based on role
    ]);
    // return $userId;
}
}
