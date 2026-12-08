<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $courseIds = Course::where('instructor_id', $userId)->pluck('id');

        $stats = [
            'courses' => $courseIds->count(),
            'published' => Course::where('instructor_id', $userId)->where('status', 'published')->count(),
            'drafts' => Course::where('instructor_id', $userId)->where('status', 'draft')->count(),
            'enrollments' => Enrollment::whereIn('course_id', $courseIds)->count(),
            'active_students' => Enrollment::whereIn('course_id', $courseIds)->whereIn('status', ['enrolled', 'in_progress'])->count(),
        ];

        $upcomingSessions = CourseSession::whereIn('course_id', $courseIds)
            ->with('course:id,title_ar,title_en,slug')
            ->where('session_at', '>=', now())
            ->orderBy('session_at')
            ->limit(5)
            ->get();

        $recentEnrollments = Enrollment::whereIn('course_id', $courseIds)
            ->with(['candidate:id,first_name,last_name', 'course:id,title_ar,title_en'])
            ->latest()
            ->limit(8)
            ->get();

        return view('instructor.dashboard', compact('stats', 'upcomingSessions', 'recentEnrollments'));
    }
}
