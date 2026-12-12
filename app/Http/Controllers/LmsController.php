<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LmsController extends Controller
{
    public function home()
    {
        return view('lms.home', [
            'courses' => Course::with('instructor')->where('is_published', true)->orderByDesc('is_featured')->take(6)->get(),
            'posts' => Post::where('is_published', true)->latest('published_at')->take(3)->get(),
            'stats' => ['learners' => User::where('role', 'student')->count(), 'courses' => Course::where('is_published', true)->count(), 'mentors' => User::where('role', 'instructor')->count()],
        ]);
    }

    public function courses(Request $request)
    {
        $courses = Course::with('instructor')->where('is_published', true)
            ->when($request->filled('search'), fn ($query) => $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')->orWhere('description', 'like', '%'.$request->search.'%');
            }))
            ->when($request->filled('level'), fn ($query) => $query->where('level', $request->level))
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->category))
            ->latest()->paginate(9)->withQueryString();

        return view('lms.courses', compact('courses'));
    }

    public function show(Course $course)
    {
        abort_unless($course->is_published || Auth::id() === $course->instructor_id || Auth::user()?->isAdmin(), 404);
        $course->load(['instructor', 'lessons', 'quizzes.questions']);
        $enrollment = $course->enrollmentFor(Auth::user());

        return view('lms.course', compact('course', 'enrollment'));
    }

    public function enroll(Request $request, Course $course)
    {
        $user = Auth::user();
        abort_unless($user->role === 'student', 403, 'Only student accounts can enroll in courses.');
        abort_unless($course->is_published, 404);
        $hasMembership = $user->subscriptions()->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now())->exists();
        $hasPayment = Payment::where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'paid')->where('provider', '!=', 'demo')->exists();
        if ($course->price > 0 && ! $hasMembership && ! $hasPayment) {
            return app(CheckoutController::class)->start($request, $course);
        }
        Enrollment::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id]);

        return redirect()->route('learning.index')->with('success', 'You are enrolled. Let the learning begin!');
    }

    public function dashboard()
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return view('dashboard.admin', ['metrics' => ['Students' => User::where('role', 'student')->count(), 'Active courses' => Course::where('is_published', true)->count(), 'Enrollments' => Enrollment::count(), 'Messages' => ContactMessage::where('status', 'new')->count()], 'recentUsers' => User::latest()->take(6)->get(), 'recentPayments' => Payment::with('user')->latest()->take(6)->get()]);
        }
        if ($user->isInstructor()) {
            $courses = $user->taughtCourses()->withCount('students')->with('lessons')->latest()->get();

            return view('dashboard.instructor', compact('courses'));
        }
        if ($user->role === 'parent') {
            $children = $user->children()->with(['courses.lessons'])->get();

            return view('dashboard.parent', compact('children'));
        }
        $enrollments = $user->enrollments()->with(['course.lessons', 'course.quizzes'])->latest()->get();

        return view('dashboard.student', compact('enrollments'));
    }

    public function blog()
    {
        return view('lms.blog', ['posts' => Post::where('is_published', true)->latest('published_at')->paginate(9)]);
    }

    public function portfolio(): View
    {
        return view('workspace.portfolio', ['posts' => Post::where('is_published', true)->where('category', 'Showcase')->latest('published_at')->paginate(9)]);
    }

    public function post(Post $post)
    {
        abort_unless($post->is_published, 404);

        return view('lms.post', compact('post'));
    }

    public function leaderboard()
    {
        return view('lms.leaderboard', ['students' => User::where('role', 'student')->orderByDesc('points')->take(20)->get()]);
    }

    public function plans()
    {
        return view('lms.plans', ['plans' => Plan::all()]);
    }

    public function contact()
    {
        return view('lms.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:160', 'phone' => 'nullable|string|max:30', 'subject' => 'required|string|max:160', 'message' => 'required|string|min:15|max:3000']);
        ContactMessage::create($data);

        return back()->with('success', 'Thank you! Our team will contact you shortly.');
    }
}
