<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\LearningProgressService;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LearningController extends Controller
{
    public function section(Course $course, string $section): View
    {
        abort_unless(array_key_exists($section, Lesson::SECTION_LABELS), 404);
        abort_unless(Auth::user()->canAccessCourse($course), 403);
        $course->load(['lessons', 'quizzes']);
        $lessons = $course->lessons->filter(fn (Lesson $lesson) => $lesson->learning_section === $section);
        $assignments = $section === 'projects' ? DB::table('assignments')->where('course_id', $course->id)->orderBy('due_at')->get() : collect();
        $progress = app(LearningProgressService::class)->percentage(Auth::user(), $course);

        return view('learning.section', compact('course', 'section', 'lessons', 'assignments', 'progress'));
    }

    public function index()
    {
        abort_unless(Auth::user()->role === 'student', 403);
        $enrollments = Auth::user()->enrollments()->with(['course.lessons', 'course.quizzes'])->latest()->get();

        return view('learning.index', compact('enrollments'));
    }

    public function lesson(Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);
        $user = Auth::user();
        $enrolled = Enrollment::where(['user_id' => $user->id, 'course_id' => $course->id])->exists();
        abort_unless($user->canAccessCourse($course) || $lesson->is_preview, 403, 'An enrollment and current course payment or membership are required.');
        $course->load('lessons');
        $completed = LessonProgress::where(['user_id' => $user->id, 'lesson_id' => $lesson->id])->whereNotNull('completed_at')->exists();
        $progress = app(LearningProgressService::class)->percentage($user, $course);

        $package = $user->canAccessCourse($course) ? app(PackageController::class)->launchToken($user, $lesson) : null;

        $videoUrl = null;
        $directVideoUrl = null;
        if ($lesson->external_url) {
            $host = strtolower(parse_url($lesson->external_url, PHP_URL_HOST) ?? '');
            $path = parse_url($lesson->external_url, PHP_URL_PATH) ?? '';
            parse_str(parse_url($lesson->external_url, PHP_URL_QUERY) ?? '', $query);
            $videoId = $host === 'youtu.be' ? trim($path, '/') : ($query['v'] ?? '');
            if (preg_match('~^/(?:embed|shorts)/([a-zA-Z0-9_-]{11})/?$~', $path, $matches)) {
                $videoId = $matches[1];
            }
            if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com', 'youtube-nocookie.com']) && is_string($videoId) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId)) {
                $parameters = ['start' => (int) $lesson->video_start_seconds, 'rel' => 0, 'playsinline' => 1, 'enablejsapi' => 1, 'origin' => request()->getSchemeAndHttpHost()];
                if ($lesson->video_end_seconds > $lesson->video_start_seconds) {
                    $parameters['end'] = (int) $lesson->video_end_seconds;
                }
                $videoUrl = 'https://www.youtube-nocookie.com/embed/'.$videoId.'?'.http_build_query($parameters);
            } elseif (parse_url($lesson->external_url, PHP_URL_SCHEME) === 'https' && preg_match('/\.(mp4|webm)$/i', $path)) {
                $directVideoUrl = preg_replace('/#.*$/', '', $lesson->external_url).'#t='.(int) $lesson->video_start_seconds.($lesson->video_end_seconds ? ','.(int) $lesson->video_end_seconds : '');
            }
        }

        return view('learning.lesson', compact('course', 'lesson', 'completed', 'progress', 'package', 'videoUrl', 'directVideoUrl'));
    }

    public function complete(Course $course, Lesson $lesson)
    {
        abort_unless($lesson->course_id === $course->id, 404);
        $user = Auth::user();
        abort_unless($user->canAccessCourse($course), 403);
        $enrollment = app(LearningProgressService::class)->complete($user, $course, $lesson);
        $progress = $enrollment->progress;

        return back()->with('success', $progress === 100 ? 'Course complete! Your achievement has been saved.' : 'Lesson marked complete. Keep going!');
    }

    public function quiz(Course $course, Quiz $quiz)
    {
        abort_unless($quiz->course_id === $course->id, 404);
        abort_unless(Auth::user()->canAccessCourse($course), 403);
        $quiz->load('questions');
        $attempts = $quiz->attempts()->where('user_id', Auth::id())->latest()->get();

        return view('learning.quiz', compact('course', 'quiz', 'attempts'));
    }

    public function submitQuiz(Request $request, Course $course, Quiz $quiz)
    {
        abort_unless($quiz->course_id === $course->id, 404);
        abort_unless(Auth::user()->canAccessCourse($course), 403);
        $quiz->load('questions');
        $request->validate(['answers' => 'required|array', 'answers.*' => 'required|string|max:20000']);
        abort_unless($quiz->questions->isNotEmpty(), 422, 'This quiz has no questions.');
        $answers = array_intersect_key($request->input('answers', []), array_flip($quiz->questions->pluck('id')->all()));
        abort_unless(count($answers) === $quiz->questions->count(), 422, 'Answer every question.');
        $correct = 0;
        $gradable = $quiz->questions->where('type', 'mcq');
        foreach ($gradable as $question) {
            if (isset($answers[$question->id]) && hash_equals((string) $question->answer, (string) $answers[$question->id])) {
                $correct++;
            }
        }
        $score = $gradable->count() ? (int) round(($correct / $gradable->count()) * 100) : 0;
        $needsReview = $quiz->questions->contains(fn ($question) => $question->type !== 'mcq');
        $passed = ! $needsReview && $score >= $quiz->passing_score;
        QuizAttempt::create(['user_id' => Auth::id(), 'quiz_id' => $quiz->id, 'score' => $score, 'passed' => $passed, 'answers' => $answers, 'submitted_at' => now(), 'needs_review' => $needsReview]);
        $rewarded = false;
        if ($passed) {
            $rewarded = app(RewardService::class)->award(Auth::user(), 'quiz:'.$quiz->id, 25);
        }

        return redirect()->route('learning.quiz', [$course, $quiz])->with('success', $needsReview ? 'Submitted. Your instructor will review the written/code answers.' : ($passed ? "Passed: {$score}%.".($rewarded ? ' You earned 25 points.' : '') : "You scored {$score}%. Review the lesson and try again."));
    }
}
