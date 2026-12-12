<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LearningProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['identity' => 'required|string', 'password' => 'required|string']);
        $field = filter_var($data['identity'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($field, $data['identity'])->where('is_active', true)->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Invalid credentials.');
        $token = Str::random(80);
        DB::table('api_tokens')->insert(['user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['token' => $token, 'token_type' => 'Bearer', 'expires_in' => 2592000]);
    }

    public function logout(Request $request): JsonResponse
    {
        DB::table('api_tokens')->where('token_hash', hash('sha256', $request->bearerToken()))->delete();

        return response()->json(['message' => 'Token revoked.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->only('id', 'name', 'email', 'role', 'points')]);
    }

    public function courses(): JsonResponse
    {
        return response()->json(Course::where('is_published', true)->with('instructor:id,name')->paginate(20));
    }

    public function course(Course $course): JsonResponse
    {
        abort_unless($course->is_published, 404);

        return response()->json(['data' => $course->load(['lessons:id,course_id,title,type,position,duration_minutes', 'instructor:id,name'])]);
    }

    public function progress(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->enrollments()->with('course:id,title,slug')->get()]);
    }

    public function complete(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        abort_unless($lesson->course_id === $course->id && $request->user()->canAccessCourse($course), 403);
        $enrollment = app(LearningProgressService::class)->complete($request->user(), $course, $lesson);

        return response()->json(['data' => $enrollment]);
    }

    public function classes(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('training_sessions')->whereIn('course_id', app(WorkspaceController::class)->courseIds($request->user()))->orderBy('starts_at')->get()]);
    }
}
