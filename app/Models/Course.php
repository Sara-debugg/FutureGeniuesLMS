<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Course extends Model
{
    protected $fillable = ['title', 'slug', 'description', 'category', 'age_group', 'duration_weeks', 'learning_outcomes', 'level', 'price', 'thumbnail', 'is_published', 'is_featured', 'instructor_id'];

    protected $casts = ['is_published' => 'boolean', 'is_featured' => 'boolean', 'price' => 'decimal:2'];

    protected static function booted()
    {
        static::creating(function ($course) {
            if (blank($course->slug)) {
                $course->slug = Str::slug($course->title).'-'.Str::lower(Str::random(5));
            }
        });
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments')->withPivot('progress', 'completed_at')->withTimestamps();
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function enrollmentFor(?User $user)
    {
        return $user ? $this->students()->where('user_id', $user->id)->first()?->pivot : null;
    }
}
