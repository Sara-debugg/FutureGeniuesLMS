<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Demo accounts are disabled in production. Use lms:create-admin.');
        }
        $password = Hash::make('password');
        $admin = User::updateOrCreate(['email' => 'admin@futuregenius.test'], ['name' => 'FutureGenius Admin', 'role' => 'admin', 'points' => 900, 'is_active' => true, 'password' => $password]);
        $instructor = User::updateOrCreate(['email' => 'ayesha@futuregenius.test'], ['name' => 'Ayesha Khan', 'role' => 'instructor', 'bio' => 'STEM educator and young creator mentor.', 'points' => 450, 'is_active' => true, 'password' => $password]);
        $student = User::updateOrCreate(['email' => 'ali@futuregenius.test'], ['name' => 'Ali Learner', 'role' => 'student', 'points' => 780, 'is_active' => true, 'password' => $password]);
        $parent = User::updateOrCreate(['email' => 'parent@futuregenius.test'], ['name' => 'Sara Parent', 'role' => 'parent', 'points' => 0, 'is_active' => true, 'password' => $password]);
        $parent->children()->syncWithoutDetaching([$student->id]);

        $catalogue = [
            ['title' => 'Python Adventures', 'slug' => 'python-adventures', 'category' => 'Coding', 'level' => 'Beginner', 'age_group' => '8-12 years', 'duration_weeks' => 6, 'price' => 0, 'is_featured' => true, 'description' => 'A playful first step into Python, logic and creative problem-solving.', 'learning_outcomes' => 'Build mini games, use variables and loops, and turn ideas into working Python projects.', 'lessons' => [['Welcome to Python', 'video', 18], ['Variables and colourful stories', 'article', 24], ['Make a guessing game', 'live', 40]], 'quiz' => ['Python starter quiz', [['What stores a piece of information?', ['a' => 'A variable', 'b' => 'A robot', 'c' => 'A browser', 'd' => 'A pixel'], 'a'], ['Which symbol starts a Python comment?', ['a' => '//', 'b' => '#', 'c' => '!', 'd' => '*'], 'b']]], 'progress' => 66],
            ['title' => 'Build Your First Robot', 'slug' => 'build-your-first-robot', 'category' => 'Robotics', 'level' => 'Beginner', 'age_group' => '9-14 years', 'duration_weeks' => 8, 'price' => 3500, 'is_featured' => true, 'description' => 'Learn electronics, sensors and coding through hands-on robot challenges.', 'learning_outcomes' => 'Understand sensors, motors and simple robotic logic while designing a moving robot.', 'lessons' => [['Meet your robot kit', 'video', 20], ['How sensors see', 'article', 22], ['Robot obstacle mission', 'live', 45]], 'quiz' => ['Robot essentials', [['What helps a robot detect its surroundings?', ['a' => 'A sensor', 'b' => 'A colour', 'c' => 'A password', 'd' => 'A keyboard'], 'a']]]],
            ['title' => 'AI Creators Lab', 'slug' => 'ai-creators-lab', 'category' => 'AI', 'level' => 'Intermediate', 'age_group' => '10-15 years', 'duration_weeks' => 6, 'price' => 4500, 'is_featured' => true, 'description' => 'Explore machine learning ideas and build responsible AI mini-projects.', 'learning_outcomes' => 'Explain how AI learns, create a tiny classifier and make thoughtful choices about responsible technology.', 'lessons' => [['AI all around us', 'video', 18], ['Teach a computer to sort', 'article', 30], ['Create an AI poster helper', 'live', 45]], 'quiz' => ['AI curiosity check', [['AI learns from what?', ['a' => 'Training examples', 'b' => 'Magic', 'c' => 'Nothing', 'd' => 'Only robots'], 'a']]]],
            ['title' => 'Web Wizards', 'slug' => 'web-wizards', 'category' => 'Web Design', 'level' => 'Intermediate', 'age_group' => '9-14 years', 'duration_weeks' => 6, 'price' => 4000, 'is_featured' => false, 'description' => 'Design and code beautiful websites with HTML, CSS and JavaScript.', 'learning_outcomes' => 'Create a responsive personal website and understand the building blocks of the web.', 'lessons' => [['Your first web page', 'video', 20], ['Style with CSS', 'article', 26], ['Launch your portfolio', 'live', 45]], 'quiz' => ['Web basics', [['What gives a web page its structure?', ['a' => 'HTML', 'b' => 'CSS', 'c' => 'A sensor', 'd' => 'Python'], 'a']]]],
        ];
        foreach ($catalogue as $item) {
            $course = Course::updateOrCreate(['slug' => $item['slug']], collect($item)->except(['lessons', 'quiz', 'progress'])->all() + ['instructor_id' => $instructor->id, 'is_published' => true]);
            foreach ($item['lessons'] as $index => $lesson) {
                Lesson::updateOrCreate(['course_id' => $course->id, 'position' => $index + 1], ['title' => $lesson[0], 'type' => $lesson[1], 'duration_minutes' => $lesson[2], 'is_preview' => $index === 0, 'content' => 'A guided activity for young creators. Take your time, try the challenge and share what you discover.']);
            }
            $quiz = Quiz::updateOrCreate(['course_id' => $course->id, 'title' => $item['quiz'][0]], ['passing_score' => 60]);
            foreach ($item['quiz'][1] as $question) {
                Question::updateOrCreate(['quiz_id' => $quiz->id, 'question' => $question[0]], ['type' => 'mcq', 'options' => $question[1], 'answer' => $question[2]]);
            }
            if (isset($item['progress'])) {
                $student->courses()->syncWithoutDetaching([$course->id => ['progress' => $item['progress']]]);
                $first = $course->lessons()->first();
                if ($first) {
                    LessonProgress::firstOrCreate(['user_id' => $student->id, 'lesson_id' => $first->id], ['completed_at' => now()]);
                }
            }
        }
        foreach ([
            ['name' => 'Explorer', 'monthly_price' => 1200, 'yearly_price' => 12000, 'features' => ['Access to free learning tracks', 'Progress dashboard', 'Parent updates']],
            ['name' => 'Creator', 'monthly_price' => 2500, 'yearly_price' => 25000, 'features' => ['Everything in Explorer', 'Premium course access', 'Weekly live mentor session', 'Achievement certificates']],
            ['name' => 'Innovator', 'monthly_price' => 4200, 'yearly_price' => 42000, 'features' => ['Everything in Creator', 'Project feedback', 'Small-group mentorship', 'Priority support']],
        ] as $plan) {
            Plan::updateOrCreate(['name' => $plan['name']], $plan);
        }
        foreach ([
            ['title' => 'How coding builds confidence in children', 'category' => 'Parent guide', 'excerpt' => 'Small projects can make a lasting difference in how children see themselves.', 'body' => 'Coding gives children a place to experiment, make mistakes safely and see the result of trying again. Start with short, playful projects and ask them what they are proud of building.'],
            ['title' => 'Five safe ways to introduce AI at home', 'category' => 'AI literacy', 'excerpt' => 'A parent-friendly guide to curiosity, safety and creativity.', 'body' => 'Talk about AI as a tool that learns patterns from examples. Encourage children to question results, protect personal information and use technology to create something helpful.'],
            ['title' => 'FutureGenius student project showcase', 'category' => 'Community', 'excerpt' => 'Celebrating the inventions our young learners are building.', 'body' => 'From robot obstacle courses to colourful websites, our learners are turning imagination into real projects. Every completed project is a reminder that they can make a difference.'],
        ] as $post) {
            Post::updateOrCreate(['slug' => str()->slug($post['title'])], $post + ['author_id' => $admin->id, 'is_published' => true, 'published_at' => now()]);
        }
    }
}
