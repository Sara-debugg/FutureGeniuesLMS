<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Post;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function courses(Request $request): View
    {
        $courses = $request->user()->isAdmin()
            ? Course::with('instructor')->latest()->get()
            : $request->user()->taughtCourses()->latest()->get();

        return view('studio.courses', [
            'courses' => $courses,
            'instructors' => User::query()
                ->where('role', 'instructor')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $data = $this->courseData($request);
        $data['instructor_id'] = $request->user()->isAdmin() && $request->filled('instructor_id')
            ? $request->integer('instructor_id')
            : $request->user()->id;
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));

        Course::create($data);

        return redirect()
            ->route('studio.courses')
            ->with('success', 'Course created. Add lessons and publish it when it is ready.');
    }

    public function editCourse(Request $request, Course $course): View
    {
        $this->guardCourse($request, $course);
        $course->load(['lessons', 'quizzes.questions']);

        return view('studio.course-edit', [
            'course' => $course,
            'instructors' => User::query()->where('role', 'instructor')->orderBy('name')->get(),
        ]);
    }

    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $this->guardCourse($request, $course);
        $data = $this->courseData($request);

        if ($request->user()->isAdmin() && $request->filled('instructor_id')) {
            $data['instructor_id'] = $request->integer('instructor_id');
        }

        $course->update($data);

        return back()->with('success', 'Course details saved.');
    }

    public function deleteCourse(Request $request, Course $course): RedirectResponse
    {
        $this->guardCourse($request, $course);
        $course->delete();

        return redirect()->route('studio.courses')->with('success', 'Course deleted.');
    }

    public function addLesson(Request $request, Course $course): RedirectResponse
    {
        $this->guardCourse($request, $course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:video,live,article,scorm'],
            'learning_section' => ['nullable', 'in:videos,projects,labs,notes'],
            'content' => ['nullable', 'string', 'max:8000'],
            'external_url' => ['required_if:type,video', 'nullable', 'url:https', 'max:500'],
            'video_creator' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'is_preview' => ['nullable', 'boolean'],
        ]);

        $data['course_id'] = $course->id;
        $data['position'] = ($course->lessons()->max('position') ?? 0) + 1;
        $data = array_merge($data, $this->videoSegment($request));
        $data['is_preview'] = $request->boolean('is_preview');

        Lesson::create($data);

        return back()->with('success', 'Lesson added to course.');
    }

    public function deleteLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->guardCourse($request, $course);
        abort_unless($lesson->course_id === $course->id, 404);
        $lesson->delete();

        return back()->with('success', 'Lesson removed.');
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->guardCourse($request, $course);
        abort_unless($lesson->course_id === $course->id, 404);
        $data = $request->validate(['title' => 'required|string|max:160', 'external_url' => 'required_if:type,video|nullable|url:https|max:500', 'video_creator' => 'nullable|string|max:255', 'content' => 'nullable|string|max:15000', 'duration_minutes' => 'required|integer|min:1|max:600', 'type' => 'required|in:video,live,article,scorm', 'is_preview' => 'nullable|boolean']);
        $data['is_preview'] = $request->boolean('is_preview');
        $data = array_merge($data, $request->validate(['learning_section' => 'nullable|in:videos,projects,labs,notes']));
        $lesson->update(array_merge($data, $this->videoSegment($request)));

        return back()->with('success', 'Lecture details saved.');
    }

    public function addQuiz(Request $request, Course $course): RedirectResponse
    {
        $this->guardCourse($request, $course);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $data['course_id'] = $course->id;

        Quiz::create($data);

        return back()->with('success', 'Quiz created. Add questions below.');
    }

    public function addQuestion(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        $request->merge(['type' => $request->input('type', 'mcq')]);
        $this->guardCourse($request, $course);
        abort_unless($quiz->course_id === $course->id, 404);

        $data = $request->validate([
            'question' => ['required', 'string', 'max:1000'],
            'type' => ['nullable', 'in:mcq,subjective,coding'],
            'option_a' => ['required_if:type,mcq', 'nullable', 'string', 'max:300'],
            'option_b' => ['required_if:type,mcq', 'nullable', 'string', 'max:300'],
            'option_c' => ['required_if:type,mcq', 'nullable', 'string', 'max:300'],
            'option_d' => ['required_if:type,mcq', 'nullable', 'string', 'max:300'],
            'answer' => ['required_if:type,mcq', 'nullable', 'in:a,b,c,d'],
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'question' => $data['question'],
            'type' => $data['type'] ?? 'mcq',
            'options' => ($data['type'] ?? 'mcq') === 'mcq' ? ['a' => $data['option_a'] ?? '', 'b' => $data['option_b'] ?? '', 'c' => $data['option_c'] ?? '', 'd' => $data['option_d'] ?? ''] : null,
            'answer' => ($data['type'] ?? 'mcq') === 'mcq' ? ($data['answer'] ?? 'a') : null,
        ]);

        return back()->with('success', 'Question added.');
    }

    public function posts(): View
    {
        return view('studio.posts', ['posts' => Post::latest()->get()]);
    }

    public function storePost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:12000'],
            'cover_image' => ['nullable', 'url:https', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;

        Post::create($data);

        return back()->with('success', 'Blog post saved.');
    }

    public function togglePost(Post $post): RedirectResponse
    {
        $isPublishing = ! $post->is_published;

        $post->update([
            'is_published' => $isPublishing,
            'published_at' => $isPublishing ? now() : null,
        ]);

        return back()->with('success', 'Post status updated.');
    }

    public function deletePost(Post $post): RedirectResponse
    {
        $post->delete();

        return back()->with('success', 'Post deleted.');
    }

    public function users(): View
    {
        return view('studio.users', [
            'users' => User::latest()->get(),
            'parents' => User::query()->where('role', 'parent')->orderBy('name')->get(),
            'students' => User::query()->where('role', 'student')->orderBy('name')->get(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:admin,instructor,student,parent'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->user()->is($user) && ($data['role'] !== 'admin' || ! $request->boolean('is_active'))) {
            return back()->withErrors(['account' => 'Your administrator account must remain active and an administrator.']);
        }

        $user->update($data);

        return back()->with('success', 'User account updated.');
    }

    public function linkChild(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parent_id' => ['required', 'exists:users,id'],
            'student_id' => ['required', 'exists:users,id'],
        ]);
        $parent = User::query()->where('role', 'parent')->findOrFail($data['parent_id']);
        $student = User::query()->where('role', 'student')->findOrFail($data['student_id']);

        $parent->children()->syncWithoutDetaching([$student->id]);

        return back()->with('success', $student->name.' is now linked to '.$parent->name.'.');
    }

    public function messages(): View
    {
        return view('studio.messages', ['messages' => ContactMessage::latest()->get()]);
    }

    public function updateMessage(ContactMessage $message): RedirectResponse
    {
        $message->update(['status' => $message->status === 'resolved' ? 'read' : 'resolved']);

        return back()->with('success', 'Message status updated.');
    }

    private function guardCourse(Request $request, Course $course): void
    {
        abort_unless($request->user()->isAdmin() || $course->instructor_id === $request->user()->id, 403);
    }

    private function videoSegment(Request $request): array
    {
        $request->merge(['video_start_seconds' => $request->input('video_start_seconds', 0)]);
        $data = $request->validate(['video_start_seconds' => 'required|integer|min:0|max:86400', 'video_end_seconds' => 'nullable|integer|gt:video_start_seconds|max:86400']);
        if (! empty($data['video_end_seconds'])) {
            if ($data['video_end_seconds'] - $data['video_start_seconds'] > 600) {
                throw ValidationException::withMessages(['video_end_seconds' => 'Keep a short lesson segment at 10 minutes or less.']);
            }
        }

        return $data + ['video_end_seconds' => null];
    }

    /**
     * @return array<string, mixed>
     */
    private function courseData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:4000'],
            'category' => ['required', 'string', 'max:80'],
            'age_group' => ['required', 'string', 'max:80'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'learning_outcomes' => ['nullable', 'string', 'max:3000'],
            'level' => ['required', 'in:Beginner,Intermediate,Advanced'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'thumbnail' => ['nullable', 'url', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'instructor_id' => [
                Rule::requiredIf(fn (): bool => $request->user()->isAdmin() && $request->filled('instructor_id')),
                'nullable',
                Rule::exists('users', 'id')->where('role', 'instructor'),
            ],
        ]);
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }
}
