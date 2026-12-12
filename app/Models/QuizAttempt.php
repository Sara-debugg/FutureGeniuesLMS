<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $fillable = ['user_id', 'quiz_id', 'score', 'passed', 'answers', 'submitted_at', 'needs_review', 'feedback'];

    protected $casts = ['answers' => 'array', 'passed' => 'boolean', 'needs_review' => 'boolean', 'submitted_at' => 'datetime'];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}
