<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Services\LearningProgressService;
use Illuminate\Database\Seeder;

class CourseVideoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lectures = [
            'python-adventures' => [
                ['Python: Hello World', 'yuc3RQ5a6Jg', 'Giraffe Academy / Mike Dane', 'Print your own welcome message and change it twice.'],
                ['Python: build a simple calculator', 'HBbrSDGGOkw', 'Giraffe Academy / Mike Dane', 'Build a two-number calculator. Test it with three different inputs.'],
            ],
            'build-your-first-robot' => [
                ['Arduino setup — video lecture', 'cd04o5yqSAU', 'Science Buddies', 'Prepare your Arduino board and development environment. Ask an adult or instructor for help with hardware connections.'],
                ['Blink an LED — video lecture', 'FKekzzj5844', 'Science Buddies', 'Practise controlling an LED with an Arduino. Explain how changing the delay changes its blinking pattern.'],
            ],
            'ai-creators-lab' => [
                ['AI and machine learning — video lecture', 'qYNweeDHiyU', 'IBM Technology', 'Watch the concept overview. In your own words, describe one example of AI you use and one limitation it has.'],
                ['How machine learning works — video lecture', '9gGnTQTYNaE', 'IBM Technology', 'Explore how models learn from examples. Make a list of training examples you would need to classify fruit.'],
            ],
            'web-wizards' => [
                ['HTML: style and color', 'eN72Ft-CCg4', 'Giraffe Academy / Mike Dane', 'Give a heading and a paragraph different colors.'],
                ['CSS: understand colors', 'jUFjErKxIPo', 'Giraffe Academy / Mike Dane', 'Try named colors and a hexadecimal color in your page.'],
            ],
        ];
        foreach ($lectures as $slug => $videos) {
            $course = Course::where('slug', $slug)->first();
            if (! $course) {
                continue;
            }
            foreach ($videos as [$title, $videoId, $creator, $notes]) {
                Lesson::firstOrCreate(['course_id' => $course->id, 'title' => $title], ['type' => 'video', 'external_url' => 'https://www.youtube.com/watch?v='.$videoId, 'video_creator' => $creator, 'content' => $notes, 'position' => ($course->lessons()->max('position') ?? 0) + 1, 'duration_minutes' => 8, 'video_start_seconds' => 0, 'video_end_seconds' => 480, 'is_preview' => false]);
            }
            foreach ($course->students as $student) {
                if (! $student->pivot->completed_at) {
                    $student->enrollments()->where('course_id', $course->id)->update(['progress' => app(LearningProgressService::class)->percentage($student, $course)]);
                }
            }
        }
        $this->call(RepairMissingLectureSourcesSeeder::class);
    }
}
