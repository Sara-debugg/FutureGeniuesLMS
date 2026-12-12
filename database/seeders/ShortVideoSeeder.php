<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class ShortVideoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $replacements = [
            'rfscVS0vtbw' => ['Python: Hello World', 'yuc3RQ5a6Jg', 'Print your own welcome message and change it twice.'],
            '8ext9G7xspg' => ['Python: build a simple calculator', 'HBbrSDGGOkw', 'Build a two-number calculator. Test it with three different inputs.'],
            'pQN-pnXPaVg' => ['HTML: style and color', 'eN72Ft-CCg4', 'Give a heading and a paragraph different colors.'],
            '1Rs2ND1ryYc' => ['CSS: understand colors', 'jUFjErKxIPo', 'Try named colors and a hexadecimal color in your page.'],
        ];
        foreach (Course::whereIn('slug', ['python-adventures', 'build-your-first-robot', 'ai-creators-lab', 'web-wizards'])->get() as $course) {
            foreach ($course->lessons()->where('type', 'video')->whereNotNull('video_creator')->get() as $lesson) {
                parse_str(parse_url($lesson->external_url ?? '', PHP_URL_QUERY) ?? '', $query);
                $id = $query['v'] ?? '';
                if (isset($replacements[$id])) {
                    [$title, $replacementId, $activity] = $replacements[$id];
                    $lesson->update(['title' => $title, 'external_url' => 'https://www.youtube.com/watch?v='.$replacementId, 'video_creator' => 'Giraffe Academy / Mike Dane', 'content' => $activity]);
                }
                $lesson->update(['video_start_seconds' => 0, 'video_end_seconds' => 480, 'duration_minutes' => 8]);
            }
        }
    }
}
