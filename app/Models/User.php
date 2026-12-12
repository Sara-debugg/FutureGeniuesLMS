<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'avatar', 'role', 'points', 'bio', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $attributes = ['is_active' => true, 'points' => 0];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'enrollments')->withPivot('progress', 'completed_at')->withTimestamps();
    }

    public function taughtCourses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function children()
    {
        return $this->belongsToMany(self::class, 'parent_student', 'parent_id', 'student_id');
    }

    public function parents()
    {
        return $this->belongsToMany(self::class, 'parent_student', 'student_id', 'parent_id');
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function quizAttempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canAccessCourse(Course $course): bool
    {
        if ($this->isAdmin() || ($this->isInstructor() && $course->instructor_id === $this->id)) {
            return true;
        }
        if ($this->role !== 'student' || ! $this->enrollments()->where('course_id', $course->id)->exists()) {
            return false;
        }

        return $course->price <= 0 || $this->payments()->where('course_id', $course->id)->where('status', 'paid')->where('provider', '!=', 'demo')->exists()
            || $this->subscriptions()->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now())->exists();
    }

    public function isInstructor(): bool
    {
        return $this->role === 'instructor';
    }
}
