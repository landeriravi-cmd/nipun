<?php

namespace Modules\Elearning\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Elearning\Models\Course;
use Modules\Elearning\Models\Lesson;
use Modules\Elearning\Models\LmsProgress;
use Illuminate\Support\Facades\Auth;

class LessonProgressController extends Controller
{
    /**
     * Mark a lesson as completed for the authenticated student.
     */
    public function markAsCompleted(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'lesson_id' => 'required|exists:lessons,id',
        ]);

        $user = Auth::user();
        
        // Ensure the student is enrolled in the course (optional but recommended)
        // $isEnrolled = Enrollment::where('user_id', $user->id)->where('course_id', $request->course_id)->exists();
        // if (!$isEnrolled) { return response()->error('Not enrolled'); }

        $progress = LmsProgress::updateOrCreate(
            [
                'user_id'   => $user->id,
                'lesson_id' => $request->lesson_id,
            ],
            [
                'course_id'    => $request->course_id,
                'is_completed' => true,
                'completed_at' => now(),
            ]
        );

        // Calculate total progress for the course
        $totalLessons = Lesson::where('course_id', $request->course_id)->count();
        $completedLessons = LmsProgress::where('user_id', $user->id)
            ->where('course_id', $request->course_id)
            ->where('is_completed', true)
            ->count();

        $percentage = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100, 2) : 0;

        return response()->json([
            'success' => true,
            'message' => 'Lesson marked as completed.',
            'data'    => [
                'lesson_id'         => $request->lesson_id,
                'course_id'         => $request->course_id,
                'course_percentage' => $percentage,
            ]
        ]);
    }

    /**
     * Get the student's progress for a specific course.
     */
    public function getCourseProgress($courseId)
    {
        $user = Auth::user();

        $totalLessons = Lesson::where('course_id', $courseId)->count();
        $completedLessons = LmsProgress::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('is_completed', true)
            ->count();

        $percentage = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100, 2) : 0;

        return response()->json([
            'success' => true,
            'data'    => [
                'course_id'         => $courseId,
                'total_lessons'     => $totalLessons,
                'completed_lessons' => $completedLessons,
                'percentage'        => $percentage,
            ]
        ]);
    }
}
