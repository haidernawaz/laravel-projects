<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        return new User([
            'name' => $row['name'],          // Excel column 'name'
            'email' => $row['email'],        // Excel column 'email'
            'password' => Hash::make($row['password']), // Excel column 'password'
        ]);
    }
}
