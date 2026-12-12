<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LmsController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LmsController::class, 'home'])->name('home');
Route::get('/learning-assets/{package}/{token}/{path}', [PackageController::class, 'asset'])->where('path', '.*')->name('package.asset');
Route::post('/webhooks/stripe', [CheckoutController::class, 'webhook'])->name('stripe.webhook');
Route::get('/courses', [LmsController::class, 'courses'])->name('courses');
Route::get('/courses/{course:slug}', [LmsController::class, 'show'])->name('courses.show');
Route::get('/blog', [LmsController::class, 'blog'])->name('blog');
Route::get('/showcase', [LmsController::class, 'portfolio'])->name('portfolio');
Route::get('/blog/{post:slug}', [LmsController::class, 'post'])->name('blog.show');
Route::get('/leaderboard', [LmsController::class, 'leaderboard'])->name('leaderboard');
Route::get('/plans', [LmsController::class, 'plans'])->name('plans');
Route::get('/contact', [LmsController::class, 'contact'])->name('contact');
Route::post('/contact', [LmsController::class, 'sendContact'])->middleware('throttle:5,1')->name('contact.send');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [AccountController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendReset'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/auth/google', [AccountController::class, 'google'])->name('oauth.google');
    Route::get('/auth/google/callback', [AccountController::class, 'googleCallback'])->name('oauth.google.callback');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/packages/{course:slug}/{lesson}/statement', [PackageController::class, 'statement'])->middleware('throttle:60,1')->name('package.statement');
    Route::post('/packages/{course:slug}/{lesson}', [PackageController::class, 'upload'])->middleware('role:admin,instructor')->name('package.upload');
    Route::get('/payments', [CheckoutController::class, 'payments'])->name('payments');
    Route::get('/checkout/{payment}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{payment}/receipt', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
    Route::post('/checkout/{payment}/stripe', [CheckoutController::class, 'stripe'])->name('checkout.stripe');
    Route::get('/payments/{payment}/receipt', [CheckoutController::class, 'downloadReceipt'])->name('payments.receipt');
    Route::post('/payments/{payment}/approve', [CheckoutController::class, 'approve'])->middleware('role:admin')->name('payments.approve');
    Route::post('/payments/{payment}/reject', [CheckoutController::class, 'reject'])->middleware('role:admin')->name('payments.reject');
    Route::get('/account', [AccountController::class, 'profile'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/workspace', [WorkspaceController::class, 'index'])->name('workspace.index');
    Route::post('/workspace/assignments', [WorkspaceController::class, 'storeAssignment'])->middleware('role:admin,instructor')->name('workspace.assignments.store');
    Route::put('/workspace/assignments/{assignment}', [WorkspaceController::class, 'updateAssignment'])->middleware('role:admin,instructor')->name('workspace.assignments.update');
    Route::post('/workspace/assignments/{assignment}/submit', [WorkspaceController::class, 'submit'])->name('workspace.submit');
    Route::post('/workspace/submissions/{submission}/grade', [WorkspaceController::class, 'grade'])->middleware('role:admin,instructor')->name('workspace.grade');
    Route::get('/workspace/submissions/{submission}/download', [WorkspaceController::class, 'download'])->name('workspace.download');
    Route::post('/workspace/sessions', [WorkspaceController::class, 'storeSession'])->middleware('role:admin,instructor')->name('workspace.sessions.store');
    Route::put('/workspace/sessions/{session}', [WorkspaceController::class, 'updateSession'])->middleware('role:admin,instructor')->name('workspace.sessions.update');
    Route::post('/workspace/sessions/{session}/attendance', [WorkspaceController::class, 'markAttendance'])->middleware('role:admin,instructor')->name('workspace.attendance');
    Route::get('/reports', [WorkspaceController::class, 'reports'])->name('workspace.reports');
    Route::post('/reports/quizzes/{attempt}/review', [WorkspaceController::class, 'reviewQuiz'])->middleware('role:admin,instructor')->name('workspace.quiz.review');
    Route::get('/achievements', [WorkspaceController::class, 'achievements'])->name('workspace.achievements');
    Route::get('/certificates/{enrollment}', [WorkspaceController::class, 'certificate'])->name('workspace.certificate');
    Route::get('/messages', [WorkspaceController::class, 'messages'])->name('workspace.messages');
    Route::get('/messages/unread-count', [WorkspaceController::class, 'unreadMessages'])->middleware('throttle:30,1')->name('workspace.messages.unread');
    Route::post('/messages', [WorkspaceController::class, 'sendMessage'])->middleware('throttle:20,1')->name('workspace.messages.send');
    Route::put('/messages/{message}', [WorkspaceController::class, 'editDirectMessage'])->middleware('throttle:20,1')->name('workspace.messages.edit');
    Route::delete('/messages/{message}', [WorkspaceController::class, 'deleteDirectMessage'])->middleware('role:admin')->name('workspace.messages.delete');
    Route::get('/dashboard', [LmsController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/courses/{course:slug}/enroll', [LmsController::class, 'enroll'])->name('courses.enroll');
    Route::post('/plans/{plan}/subscribe', [SubscriptionController::class, 'subscribe'])->name('plans.subscribe');

    Route::middleware('role:student')->prefix('learn')->name('learning.')->group(function () {
        Route::get('/', [LearningController::class, 'index'])->name('index');
        Route::get('/{course:slug}/sections/{section}', [LearningController::class, 'section'])->name('section');
        Route::get('/{course:slug}/lessons/{lesson}', [LearningController::class, 'lesson'])->name('lesson');
        Route::post('/{course:slug}/lessons/{lesson}/complete', [LearningController::class, 'complete'])->name('complete');
        Route::get('/{course:slug}/quizzes/{quiz}', [LearningController::class, 'quiz'])->name('quiz');
        Route::post('/{course:slug}/quizzes/{quiz}', [LearningController::class, 'submitQuiz'])->name('quiz.submit');
    });

    Route::middleware('role:admin,instructor')->prefix('studio')->name('studio.')->group(function () {
        Route::get('/courses', [StudioController::class, 'courses'])->name('courses');
        Route::post('/courses', [StudioController::class, 'storeCourse'])->name('courses.store');
        Route::get('/courses/{course}/edit', [StudioController::class, 'editCourse'])->name('courses.edit');
        Route::put('/courses/{course}', [StudioController::class, 'updateCourse'])->name('courses.update');
        Route::delete('/courses/{course}', [StudioController::class, 'deleteCourse'])->name('courses.delete');
        Route::post('/courses/{course}/lessons', [StudioController::class, 'addLesson'])->name('lessons.store');
        Route::delete('/courses/{course}/lessons/{lesson}', [StudioController::class, 'deleteLesson'])->name('lessons.delete');
        Route::put('/courses/{course}/lessons/{lesson}', [StudioController::class, 'updateLesson'])->name('lessons.update');
        Route::post('/courses/{course}/quizzes', [StudioController::class, 'addQuiz'])->name('quizzes.store');
        Route::post('/courses/{course}/quizzes/{quiz}/questions', [StudioController::class, 'addQuestion'])->name('questions.store');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
        Route::put('/plans/{plan}', [WorkspaceController::class, 'updatePlan'])->name('plans.update');
        Route::put('/badges/{badge}', [WorkspaceController::class, 'saveBadge'])->name('badges.update');
        Route::get('/posts', [StudioController::class, 'posts'])->name('posts');
        Route::post('/posts', [StudioController::class, 'storePost'])->name('posts.store');
        Route::patch('/posts/{post}/toggle', [StudioController::class, 'togglePost'])->name('posts.toggle');
        Route::delete('/posts/{post}', [StudioController::class, 'deletePost'])->name('posts.delete');
        Route::get('/users', [StudioController::class, 'users'])->name('users');
        Route::patch('/users/{user}', [StudioController::class, 'updateUser'])->name('users.update');
        Route::post('/parent-links', [StudioController::class, 'linkChild'])->name('parent-links.store');
        Route::get('/messages', [StudioController::class, 'messages'])->name('messages');
        Route::patch('/messages/{message}', [StudioController::class, 'updateMessage'])->name('messages.update');
    });
});
