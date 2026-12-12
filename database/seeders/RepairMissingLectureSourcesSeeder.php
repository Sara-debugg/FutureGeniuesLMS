<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

class RepairMissingLectureSourcesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sources = [
            ['python-adventures', 'Welcome to Python', 'yuc3RQ5a6Jg', 'Giraffe Academy / Mike Dane'],
            ['build-your-first-robot', 'Meet your robot kit', 'cd04o5yqSAU', 'Science Buddies'],
            ['ai-creators-lab', 'AI all around us', 'qYNweeDHiyU', 'IBM Technology'],
            ['web-wizards', 'Your first web page', 'eN72Ft-CCg4', 'Giraffe Academy / Mike Dane'],
        ];
        foreach ($sources as [$slug, $title, $videoId, $creator]) {
            $course = Course::where('slug', $slug)->first();
            if (! $course) {
                continue;
            }
            Lesson::where('course_id', $course->id)->where('title', $title)->where('type', 'video')->where(fn ($query) => $query->whereNull('external_url')->orWhere('external_url', ''))->update(['external_url' => 'https://www.youtube.com/watch?v='.$videoId, 'video_creator' => $creator, 'video_start_seconds' => 0, 'video_end_seconds' => 480, 'duration_minutes' => 8]);
        }
    }
}
