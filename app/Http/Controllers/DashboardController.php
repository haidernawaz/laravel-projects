<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class DashboardController extends Controller
{
  public function index(Request $request)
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

    return view('dashboard', compact('users'));
}


}

