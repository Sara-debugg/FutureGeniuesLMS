<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LearningProgressService
{
    public function percentage(User $user, Course $course): int
    {
        $total = $course->lessons()->count();
        $done = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->whereIn('lesson_id', $course->lessons()->select('id'))->count();

        return $total > 0 ? (int) floor($done / $total * 100) : 0;
    }

    public function complete(User $user, Course $course, Lesson $lesson): Enrollment
    {
        abort_unless($user->role === 'student' && $lesson->course_id === $course->id && $user->canAccessCourse($course), 403);

        return DB::transaction(function () use ($user, $course, $lesson): Enrollment {
            $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->lockForUpdate()->firstOrFail();
            $record = LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id], ['completed_at' => now()]);
            if ($record->completed_at === null) {
                $record->update(['completed_at' => now()]);
            }
            $progress = $this->percentage($user, $course);
            $enrollment->update(['progress' => $progress, 'completed_at' => $progress === 100 ? ($enrollment->completed_at ?? now()) : null]);
            if ($progress === 100) {
                app(RewardService::class)->award($user, 'course:'.$course->id, 100);
            }

            return $enrollment;
        });
    }
}
