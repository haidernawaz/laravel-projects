<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class UsersViewExport implements FromView
{
    protected $role;

    public function __construct($role = null)
    {
        $this->role = $role;
    }

     public function view(): View
    {
        return view('users-data', [
            'users' => User::all() // all users
        ]);
    }
}
