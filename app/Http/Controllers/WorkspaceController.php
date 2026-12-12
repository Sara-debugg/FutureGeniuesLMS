<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\RewardService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceController extends Controller
{
    public function courseIds(User $user): array
    {
        return match ($user->role) {
            'admin' => Course::pluck('id')->all(),
            'instructor' => $user->taughtCourses()->pluck('id')->all(),
            'parent' => Enrollment::whereIn('user_id', $user->children()->pluck('users.id'))->pluck('course_id')->all(),
            default => $user->courses()->get()->filter(fn ($course) => $user->canAccessCourse($course))->pluck('id')->all(),
        };
    }

    private function canManage(User $user, int $courseId): void
    {
        abort_unless($user->isAdmin() || ($user->isInstructor() && $user->taughtCourses()->whereKey($courseId)->exists()), 403);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $ids = $this->courseIds($user);
        $learnerIds = $user->role === 'parent' ? $user->children()->pluck('users.id')->all() : [$user->id];
        $assignments = DB::table('assignments')->join('courses', 'courses.id', '=', 'assignments.course_id')->whereIn('course_id', $ids)->select('assignments.*', 'courses.title as course_title')->orderBy('due_at')->get();
        $sessions = DB::table('training_sessions')->join('courses', 'courses.id', '=', 'training_sessions.course_id')->whereIn('course_id', $ids)->select('training_sessions.*', 'courses.title as course_title')->orderBy('starts_at')->get();
        $submissions = DB::table('submissions')->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')->join('users', 'users.id', '=', 'submissions.user_id')->whereIn('assignments.course_id', $ids)->when(! in_array($user->role, ['admin', 'instructor']), fn ($q) => $q->whereIn('submissions.user_id', $learnerIds))->select('submissions.*', 'assignments.title', 'assignments.max_score', 'users.name')->get();
        $attendance = DB::table('attendance')->whereIn('training_session_id', $sessions->pluck('id'))->when(! in_array($user->role, ['admin', 'instructor']), fn ($q) => $q->whereIn('user_id', $learnerIds))->get();

        return view('workspace.index', compact('assignments', 'sessions', 'submissions', 'attendance') + ['courses' => Course::whereIn('id', $ids)->get(), 'enrollments' => Enrollment::with('user')->whereIn('course_id', $ids)->when(! in_array($user->role, ['admin', 'instructor']), fn ($q) => $q->whereIn('user_id', $learnerIds))->get()]);
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $data = $request->validate(['course_id' => 'required|exists:courses,id', 'title' => 'required|string|max:180', 'instructions' => 'required|string|max:15000', 'type' => 'required|in:subjective,coding,project', 'max_score' => 'required|integer|min:1|max:1000', 'due_at' => 'nullable|date']);
        $this->canManage($request->user(), (int) $data['course_id']);
        DB::table('assignments')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Assignment published.');
    }

    public function submit(Request $request, int $assignment): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $task = DB::table('assignments')->find($assignment);
        abort_unless($task, 404);
        abort_unless($request->user()->canAccessCourse(Course::findOrFail($task->course_id)), 403);
        if ($task->is_closed || ($task->due_at && now()->gt($task->due_at))) {
            return back()->withErrors(['answer' => 'Submissions are closed. Ask your instructor to reopen or extend the deadline.'])->withInput();
        }
        $data = $request->validate(['answer' => 'required|string|max:50000', 'file' => 'nullable|file|mimes:pdf,txt,png,jpg,jpeg,docx|max:10240']);
        $existing = DB::table('submissions')->where('assignment_id', $assignment)->where('user_id', $request->user()->id)->first();
        abort_if($existing?->graded_at, 422, 'This submission has already been graded.');
        DB::table('submissions')->updateOrInsert(['assignment_id' => $assignment, 'user_id' => $request->user()->id], ['answer' => $data['answer'], 'file_path' => $request->hasFile('file') ? $request->file('file')->store('submissions', 'local') : $existing?->file_path, 'created_at' => $existing?->created_at ?? now(), 'updated_at' => now()]);

        return back()->with('success', 'Work submitted for instructor review.');
    }

    public function grade(Request $request, int $submission, RewardService $rewards): RedirectResponse
    {
        $work = DB::table('submissions')->find($submission);
        abort_unless($work, 404);
        $task = DB::table('assignments')->find($work->assignment_id);
        $this->canManage($request->user(), $task->course_id);
        $data = $request->validate(['score' => 'required|integer|min:0|max:'.$task->max_score, 'feedback' => 'required|string|max:5000']);
        DB::table('submissions')->where('id', $submission)->update($data + ['graded_at' => now(), 'updated_at' => now()]);
        if ($data['score'] >= $task->max_score * .6) {
            $rewards->award(User::findOrFail($work->user_id), 'assignment:'.$work->assignment_id, 40);
        }

        return back()->with('success', 'Grade and feedback saved.');
    }

    public function download(Request $request, int $submission): StreamedResponse
    {
        $work = DB::table('submissions')->find($submission);
        abort_unless($work && $work->file_path, 404);
        $task = DB::table('assignments')->find($work->assignment_id);
        if ($request->user()->id !== $work->user_id && ! ($request->user()->role === 'parent' && $request->user()->children()->where('users.id', $work->user_id)->exists())) {
            $this->canManage($request->user(), $task->course_id);
        }

        abort_unless(Storage::disk('local')->exists($work->file_path), 404);

        return Storage::disk('local')->download($work->file_path);
    }

    public function storeSession(Request $request): RedirectResponse
    {
        $data = $request->validate(['course_id' => 'required|exists:courses,id', 'title' => 'required|string|max:180', 'mode' => 'required|in:zoom,teams,in_person', 'location' => 'required_if:mode,in_person|nullable|string|max:255', 'meeting_url' => 'required_unless:mode,in_person|nullable|url:https|max:1000', 'starts_at' => 'required|date|after:now', 'duration_minutes' => 'required|integer|min:5|max:600']);
        $this->canManage($request->user(), (int) $data['course_id']);
        DB::table('training_sessions')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Class scheduled.');
    }

    public function markAttendance(Request $request, int $session): RedirectResponse
    {
        $class = DB::table('training_sessions')->find($session);
        abort_unless($class, 404);
        $this->canManage($request->user(), $class->course_id);
        abort_if($class->status === 'cancelled', 422, 'Attendance cannot be recorded for a cancelled class.');
        $data = $request->validate(['user_id' => 'required|integer', 'status' => 'required|in:present,absent,late']);
        abort_unless(Enrollment::where('course_id', $class->course_id)->where('user_id', $data['user_id'])->exists(), 422);
        DB::table('attendance')->updateOrInsert(['training_session_id' => $session, 'user_id' => $data['user_id']], ['status' => $data['status'], 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Attendance saved.');
    }

    public function achievements(Request $request): View
    {
        $ids = $request->user()->role === 'parent' ? $request->user()->children()->pluck('users.id')->all() : [$request->user()->id];

        return view('workspace.achievements', ['badges' => DB::table('user_badge')->join('badges', 'badges.id', '=', 'user_badge.badge_id')->join('users', 'users.id', '=', 'user_badge.user_id')->whereIn('user_badge.user_id', $ids)->select('badges.*', 'users.name as learner', 'user_badge.awarded_at')->get(), 'enrollments' => Enrollment::with('course', 'user')->whereIn('user_id', $ids)->whereNotNull('completed_at')->get()]);
    }

    public function certificate(Request $request, Enrollment $enrollment): View
    {
        abort_unless($enrollment->completed_at && ($request->user()->id === $enrollment->user_id || $request->user()->isAdmin() || ($request->user()->role === 'parent' && $request->user()->children()->where('users.id', $enrollment->user_id)->exists())), 403);

        return view('workspace.certificate', compact('enrollment'));
    }

    public function reports(Request $request): View|StreamedResponse
    {
        $user = $request->user();
        $ids = $this->courseIds($user);
        $enrollments = Enrollment::with('user', 'course')->whereIn('course_id', $ids)->when($user->role === 'student', fn ($q) => $q->where('user_id', $user->id))->when($user->role === 'parent', fn ($q) => $q->whereIn('user_id', $user->children()->pluck('users.id')))->get();
        $attempts = QuizAttempt::with('quiz')->whereIn('user_id', $enrollments->pluck('user_id'))->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $ids))->latest()->get();
        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($enrollments): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Learner', 'Course', 'Progress', 'Completed'], escape: '');
                foreach ($enrollments as $row) {
                    fputcsv($handle, [preg_replace('/^[=+@-]/', "'", $row->user->name), preg_replace('/^[=+@-]/', "'", $row->course->title), $row->progress.'%', $row->completed_at?->format('Y-m-d') ?? ''], escape: '');
                }
                fclose($handle);
            }, 'learning-report.csv', ['Content-Type' => 'text/csv']);
        }

        return view('workspace.reports', compact('enrollments', 'attempts') + ['courses' => Course::whereIn('id', $ids)->withCount('students')->get(), 'revenue' => $user->isAdmin() ? DB::table('payments')->where('status', 'paid')->where('provider', '!=', 'demo')->sum('amount') : null]);
    }

    public function reviewQuiz(Request $request, QuizAttempt $attempt, RewardService $rewards): RedirectResponse
    {
        $this->canManage($request->user(), $attempt->quiz->course_id);
        $data = $request->validate(['score' => 'required|integer|min:0|max:100', 'feedback' => 'required|string|max:5000']);
        $passed = $data['score'] >= $attempt->quiz->passing_score;
        $attempt->update($data + ['passed' => $passed, 'needs_review' => false]);
        if ($passed) {
            $rewards->award(User::findOrFail($attempt->user_id), 'quiz:'.$attempt->quiz_id, 25);
        }

        return back()->with('success', 'Assessment reviewed.');
    }

    private function recipients(User $user): Collection
    {
        $ids = $this->courseIds($user);

        return User::where('is_active', true)->where('id', '!=', $user->id)->where(function ($q) use ($user, $ids): void {
            $q->where('role', 'admin');
            if ($user->isAdmin()) {
                $q->orWhereNotNull('id');
            } elseif ($user->isInstructor()) {
                $learners = Enrollment::whereIn('course_id', $ids)->pluck('user_id');
                $q->orWhereIn('id', $learners)->orWhereIn('id', DB::table('parent_student')->whereIn('student_id', $learners)->pluck('parent_id'));
            } else {
                $q->orWhereIn('id', Course::whereIn('id', $ids)->pluck('instructor_id'));
            }
        })->orderBy('name')->get();
    }

    public function messages(Request $request): View
    {
        $messages = DB::table('direct_messages')->join('users as sender', 'sender.id', '=', 'direct_messages.sender_id')->join('users as recipient', 'recipient.id', '=', 'direct_messages.recipient_id')->leftJoin('direct_messages as replied', 'replied.id', '=', 'direct_messages.reply_to_id')->whereNull('direct_messages.deleted_at')->when(! $request->user()->isAdmin(), fn ($query) => $query->where(fn ($q) => $q->where('direct_messages.sender_id', $request->user()->id)->orWhere('direct_messages.recipient_id', $request->user()->id)))->select('direct_messages.*', 'sender.name as sender', 'recipient.name as recipient', 'replied.body as reply_body', 'replied.deleted_at as reply_deleted_at')->latest('direct_messages.created_at')->orderByDesc('direct_messages.id')->paginate(20);
        DB::table('direct_messages')->whereIn('id', $messages->pluck('id'))->where('recipient_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        foreach ($messages as $message) {
            if ($message->recipient_id === $request->user()->id && ! $message->read_at) {
                $message->read_at = now()->toDateTimeString();
            }
        }

        return view('workspace.messages', ['recipients' => $this->recipients($request->user()), 'messages' => $messages]);
    }

    public function unreadMessages(Request $request): JsonResponse
    {
        return response()->json(['count' => DB::table('direct_messages')->where('recipient_id', $request->user()->id)->whereNull('read_at')->whereNull('deleted_at')->count()])->header('Cache-Control', 'private, no-store');
    }

    public function editDirectMessage(Request $request, int $message): RedirectResponse
    {
        $original = DB::table('direct_messages')->where('id', $message)->whereNull('deleted_at')->first();
        abort_unless($original, 404);
        abort_unless($original->sender_id === $request->user()->id, 403, 'You can only edit your own messages.');
        $data = $request->validate(['body' => 'required|string|max:5000']);
        abort_unless(DB::table('direct_messages')->where('id', $message)->whereNull('deleted_at')->exists(), 404);
        DB::table('direct_messages')->where('id', $message)->whereNull('deleted_at')->update($data + ['edited_at' => now(), 'edited_by' => $request->user()->id, 'updated_at' => now()]);

        return back()->with('success', 'Your message has been updated.');
    }

    public function deleteDirectMessage(Request $request, int $message): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless(DB::table('direct_messages')->where('id', $message)->whereNull('deleted_at')->exists(), 404);
        DB::table('direct_messages')->where('id', $message)->whereNull('deleted_at')->update(['deleted_at' => now(), 'deleted_by' => $request->user()->id, 'updated_at' => now()]);

        return back()->with('success', 'Message removed from conversations. Its record is retained for recovery.');
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $data = $request->validate(['recipient_id' => 'required|integer', 'body' => 'required|string|max:5000', 'reply_to_id' => 'nullable|integer']);
        if (! empty($data['reply_to_id'])) {
            $original = DB::table('direct_messages')->where('id', $data['reply_to_id'])->whereNull('deleted_at')->first();
            abort_unless($original && $original->recipient_id === $request->user()->id && $original->sender_id === (int) $data['recipient_id'], 403, 'You can only reply to a message addressed to you, and only to its sender.');
        }
        abort_unless($this->recipients($request->user())->contains('id', $data['recipient_id']), 403);
        DB::table('direct_messages')->insert($data + ['sender_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Message sent.');
    }

    public function settings(): View
    {
        return view('workspace.settings', ['plans' => Plan::all(), 'badges' => DB::table('badges')->orderBy('points_required')->get()]);
    }

    public function updateAssignment(Request $request, int $assignment): RedirectResponse
    {
        $task = DB::table('assignments')->find($assignment);
        abort_unless($task, 404);
        $this->canManage($request->user(), $task->course_id);
        $data = $request->validate(['title' => 'required|string|max:180', 'instructions' => 'required|string|max:15000', 'due_at' => 'nullable|date', 'is_closed' => 'required|boolean']);
        DB::table('assignments')->where('id', $assignment)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Assignment updated. Existing submissions and grades have been preserved.');
    }

    public function updateSession(Request $request, int $session): RedirectResponse
    {
        $class = DB::table('training_sessions')->find($session);
        abort_unless($class, 404);
        $this->canManage($request->user(), $class->course_id);
        $data = $request->validate(['title' => 'required|string|max:180', 'mode' => 'required|in:zoom,teams,in_person', 'location' => 'required_if:mode,in_person|nullable|string|max:255', 'meeting_url' => 'required_unless:mode,in_person|nullable|url:https|max:1000', 'starts_at' => 'required|date', 'duration_minutes' => 'required|integer|min:5|max:600', 'status' => 'required|in:scheduled,cancelled', 'cancellation_reason' => 'required_if:status,cancelled|nullable|string|max:2000']);
        if ($data['status'] === 'scheduled' && ! Carbon::parse($data['starts_at'])->equalTo(Carbon::parse($class->starts_at)) && now()->gt($data['starts_at'])) {
            throw ValidationException::withMessages(['starts_at' => 'Choose a future time when rescheduling a class.']);
        }
        DB::table('training_sessions')->where('id', $session)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Class updated. Learners and linked parents can see the latest status in their workspace.');
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'monthly_price' => 'required|numeric|min:1|max:999999', 'yearly_price' => 'required|numeric|min:1|max:999999', 'features' => 'required|string|max:3000']);
        $data['features'] = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $data['features']))));
        $plan->update($data);

        return back()->with('success', 'Membership pricing saved. Existing invoices keep their original amount.');
    }

    public function saveBadge(Request $request, int $badge): RedirectResponse
    {
        abort_unless(DB::table('badges')->where('id', $badge)->exists(), 404);
        $data = $request->validate(['name' => 'required|string|max:100', 'description' => 'required|string|max:500', 'icon' => 'required|string|max:20', 'points_required' => 'required|integer|min:1|max:100000']);
        DB::table('badges')->where('id', $badge)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Badge rule saved. Previously earned badges remain in learner history.');
    }
}
