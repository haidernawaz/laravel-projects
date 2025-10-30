<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Subject;

class SubjectController extends Controller
{
    public function store(Request $r)
    {
        try {
            $r->validate([
                'name' => 'required|string|max:255'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        }

        $subject = Subject::create([
            'name' => $r->name
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subject added successfully',
            'data'    => $subject
        ]);
    }
}
