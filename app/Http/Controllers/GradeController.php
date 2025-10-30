<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use \App\Models\Grade;
use \App\Models\User;


class GradeController extends Controller {
    // Teacher enters marks
    public function store(Request $r) 
{
    try {
        $r->validate([
            'student_id'     => 'required|exists:users,id',
            'subject_id'     => 'required|exists:subjects,id',
            'marks_obtained' => 'required|integer|min:0',
            'total_marks'    => 'required|integer|min:1'
        ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors'  => $e->errors(),
        ], 422);
    }

    // ✅ Only teachers can enter marks
    if ($r->user()->role !== 'teacher') {
        return response()->json([
            'success' => false,
            'message' => 'Only teachers can enter marks'
        ], 403);
    }

    // ✅ Ensure student_id really belongs to a student
    $student = User::where('id', $r->student_id)
                                ->where('role', 'student')
                                ->first();

    if (!$student) {
        return response()->json([
            'success' => false,
            'message' => 'The provided student_id does not belong to a student.'
        ], 422);
    }

    // ✅ Save or update grade
    $grade = Grade::updateOrCreate(
        ['student_id' => $r->student_id, 'subject_id' => $r->subject_id],
        ['marks_obtained' => $r->marks_obtained, 'total_marks' => $r->total_marks]
    );

    return response()->json([
        'success' => true,
        'message' => 'Saved',
        'data'    => $grade
    ]);
}


    // Student result
    public function result(User $student, Request $r) 
{
    // ✅ Student can only see their own results
    if ($r->user()->role === 'student' && $r->user()->id !== $student->id) {
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized to view other students\' results.'
        ], 403);
    }

    // ✅ Ensure the given user is actually a student
    if ($student->role !== 'student') {
        return response()->json([
            'success' => false,
            'message' => 'The provided user is not a student.'
        ], 422);
    }

    // ✅ Fetch grades
    $grades = Grade::where('student_id', $student->id)->get();

    $obt   = $grades->sum('marks_obtained');
    $total = $grades->sum('total_marks');
    $perc  = $total ? round($obt / $total * 100, 2) : 0;

    return response()->json([
        'success'        => true,
        'total_obtained' => $obt,
        'total_marks'    => $total,
        'percentage'     => $perc,
        'breakdown'      => $grades
    ]);
}

public function apiMyGrade(Request $request)
    {
        $student = $request->user();

        if ($student->role !== 'student') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grades = Grade::where('student_id', $student->id)
                       ->orderBy('subject')
                       ->get(['subject_id', 'grade']);

        return response()->json([
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ],
            'grades' => $grades
        ]);
    }

}
