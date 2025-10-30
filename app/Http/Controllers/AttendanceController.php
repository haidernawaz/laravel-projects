<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Support\Facades\Auth;


class AttendanceController extends Controller
{
    public function mark(Request $r) 
    {
        try {
            $r->validate([
                'student_id' => 'required|exists:users,id',
                'date'       => 'required|date',
                'status'     => 'required|in:Present,Absent'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        }

        // Only teacher can mark attendance
        if ($r->user()->role !== 'teacher') {
            return response()->json(['message' => 'Only teachers can mark attendance'], 403);
        }

        // Ensure student_id belongs to a student
        $student = User::where('id', $r->student_id)
                        ->where('role', 'student')
                        ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'The provided student_id does not belong to a student.'
            ], 422);
        }

        // Save or update attendance
        $att = Attendance::updateOrCreate(
            ['student_id' => $r->student_id, 'date' => $r->date],
            ['status'     => $r->status]
        );

        return response()->json([
            'success' => true,
            'message' => 'Saved',
            'data'    => $att
        ]);
    }

    /**
     * Web: Show form for teacher to mark attendance
     */
    public function form()
    {
        $students = User::where('role', 'student')->orderBy('name')->get();
        
        return view('attendance.mark', compact('students'));
       
    }

    /**
     * Web: Handle form submission and reuse API logic
     */
    public function markWeb(Request $request)
    {
        // Normalize status
        $request->merge(['status' => ucfirst(strtolower($request->status))]);
        $response = $this->mark($request);

        if ($response->getData()->success) {
            return back()->with('success', $response->getData()->message);
        } else {
            return back()->with('error', $response->getData()->message);
        }
    }

    /**
     * API: Get attendance report for a student
     */
    public function report(User $student)
    {
        $user = Auth::user();


        if ($user->role === 'student' && $user->id !== $student->id) {
            abort(403, 'Unauthorized access');
        }

        $total = Attendance::where('student_id', $student->id)->count();
        $present = Attendance::where('student_id', $student->id)->where('status','Present')->count();
        $absent = $total - $present;
        $percentage = $total ? round($present / $total * 100, 2) : 0;

        return response()->json(compact('total', 'present', 'absent', 'percentage'));
    }

    /**
     * Student: View their own attendance
     */
    public function myReport()
    {
        $student = Auth::user();

        if ($student->role !== 'student') {
            abort(403, 'Only students can access this page');
        }

        $stats = json_decode($this->report($student)->getContent(), true);

        $logs = Attendance::where('student_id', $student->id)
                          ->orderBy('date', 'desc')
                          ->get();

        return view('attendance.report', compact('student', 'stats', 'logs'));
    }

    /**
     * Teacher: View report page for selecting students
     */
    public function teacherReportPage()
    {
        $user = Auth::user();
        if ($user->role !== 'teacher') {
            abort(403, 'Only teachers can access this page');
        }

        $students = User::where('role', 'student')->get();
        return view('attendance.teacher_report', compact('students'));
    }

    /**
     * Teacher: Generate selected student report
     */
    public function teacherReport(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'teacher') {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'student_id' => 'required|exists:users,id',
        ]);

        $student = User::findOrFail($request->student_id);
        $stats = json_decode($this->report($student)->getContent(), true);
        $logs = Attendance::where('student_id', $student->id)
                          ->orderBy('date', 'desc')
                          ->get();

        return view('attendance.report', compact('student', 'stats', 'logs'));
    

        
}














































    // Teacher marks attendance
//     public function mark(Request $r) 
// {
//     try {
//         $r->validate([
//             'student_id' => 'required|exists:users,id',
//             'date'       => 'required|date',
//             'status'     => 'required|in:present,absent'
//         ]);
//     } catch (\Illuminate\Validation\ValidationException $e) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Validation failed',
//             'errors'  => $e->errors(),
//         ], 422);
//     }

//     // ✅ Only teacher can mark attendance
//     if ($r->user()->role !== 'teacher') {
//         return response()->json(['message' => 'Only teachers can mark attendance'], 403);
//     }

//     // ✅ Ensure given student_id actually belongs to a student
//     $student = \App\Models\User::where('id', $r->student_id)
//                                 ->where('role', 'student')
//                                 ->first();

//     if (!$student) {
//         return response()->json([
//             'success' => false,
//             'message' => 'The provided student_id does not belong to a student.'
//         ], 422);
//     }

//     // ✅ Save or update attendance
//     $att = Attendance::updateOrCreate(
//         ['student_id' => $r->student_id, 'date' => $r->date],
//         ['status'     => $r->status]
//     );

//     return response()->json([
//         'success' => true,
//         'message' => 'Saved',
//         'data'    => $att
//     ]);
// }


//     // Attendance report
//     public function report(User $student) {
//         $total = Attendance::where('student_id',$student->id)->count();
//         $present = Attendance::where('student_id',$student->id)->where('status','Present')->count();
//         $absent = $total - $present;
//         $percentage = $total ? round($present/$total*100,2) : 0;
//         return response()->json(compact('total','present','absent','percentage'));
//     }
}
