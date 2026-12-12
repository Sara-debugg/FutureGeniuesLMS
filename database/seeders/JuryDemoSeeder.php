<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class JuryDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Jury demo data is for local/staging use only.');
        }
        $course = Course::where('slug', 'python-adventures')->firstOrFail();
        $interactive = Lesson::firstOrCreate(['course_id' => $course->id, 'title' => 'Interactive logic lab'], ['type' => 'scorm', 'position' => 4, 'duration_minutes' => 10, 'content' => 'Use the interactive challenge to practise remainder logic.']);
        $directory = 'packages/jury-logic-lab';
        foreach (['index.html', 'imsmanifest.xml'] as $file) {
            Storage::disk('local')->put($directory.'/'.$file, file_get_contents(resource_path('demo-scorm/'.$file)));
        }
        DB::table('learning_packages')->updateOrInsert(['lesson_id' => $interactive->id], ['directory' => $directory, 'entrypoint' => 'index.html', 'standard' => 'scorm12', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('assignments')->updateOrInsert(['course_id' => $course->id, 'title' => 'Python number detective'], ['instructions' => "Write a Python function named classify(number). Return 'even' for even numbers and 'odd' for odd numbers.\nTest it with 2, 7 and 0. Explain why your solution works.", 'type' => 'coding', 'max_score' => 100, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('training_sessions')->updateOrInsert(['course_id' => $course->id, 'title' => 'Coding workshop — jury demonstration'], ['mode' => 'in_person', 'location' => 'FutureGenius learning lab (demo venue)', 'starts_at' => now()->addDay()->setTime(15, 0), 'duration_minutes' => 60, 'created_at' => now(), 'updated_at' => now()]);
        foreach ($course->lessons as $index => $lesson) {
            if ($lesson->content === 'A guided activity for young creators. Take your time, try the challenge and share what you discover.') {
                $notes = ["Welcome to Python\nPython follows the instructions you write. Try this first program:\n\nprint('Hello, FutureGenius!')\n\nUse quotes around text. Challenge: print your favourite invention on the next line.", "Variables and stories\nVariables remember information:\n\nname = 'Ali'\nage = 12\nprint(name, age)\n\nChallenge: create variables for your robot's name and speed. Change the speed and print the new value.", "Build a guessing game\nsecret = 7\nguess = int(input('Guess a number: '))\nif guess == secret:\n    print('You found it!')\nelse:\n    print('Try again!')\n\nChallenge: use a while loop to keep asking until the guess is correct."];
                $lesson->update(['content' => $notes[$index] ?? $notes[0], 'type' => 'article']);
            }
        }
        $learner = User::where('email', 'ali@futuregenius.test')->first();
        if ($learner) {
            $total = $course->lessons()->count();
            $done = $learner->lessonProgress()->whereIn('lesson_id', $course->lessons()->pluck('id'))->count();
            $learner->enrollments()->where('course_id', $course->id)->update(['progress' => $total ? round($done / $total * 100) : 0]);
        }
    }
}
