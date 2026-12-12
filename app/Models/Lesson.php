<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    public const SECTION_LABELS = ['videos' => 'Video Lectures', 'projects' => 'Mini Projects', 'labs' => 'Logic Lab', 'notes' => 'Notes & Resources', 'quizzes' => 'Quizzes'];

    protected $fillable = ['course_id', 'title', 'type', 'content', 'external_url', 'position', 'duration_minutes', 'is_preview', 'video_creator', 'video_start_seconds', 'video_end_seconds', 'learning_section'];

    protected $casts = ['is_preview' => 'boolean'];

    public function getLearningSectionAttribute(?string $value): string
    {
        return $value ?: match ($this->type) {
            'video' => 'videos',
            'scorm' => 'labs',
            'live' => 'projects',
            default => 'notes',
        };
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }
}
