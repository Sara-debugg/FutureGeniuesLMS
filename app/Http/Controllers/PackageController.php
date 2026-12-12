<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LearningProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PackageController extends Controller
{
    public function upload(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->course_id === $course->id && ($request->user()->isAdmin() || $course->instructor_id === $request->user()->id), 403);
        $request->validate(['package' => 'required|file|mimes:zip|max:20480']);
        $zip = new \ZipArchive;
        abort_unless($zip->open($request->file('package')->getRealPath()) === true, 422, 'Invalid ZIP.');
        try {
            abort_if($zip->numFiles > 2000, 422, 'Package has too many files.');
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $name = $entry['name'];
                $total += $entry['size'];
                abort_if(str_contains($name, '\\') || str_contains($name, '..') || str_contains($name, ':') || str_starts_with($name, '/') || $total > 104857600 || $entry['size'] > 20971520, 422, 'Unsafe or oversized package.');
                $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                abort_if(($attributes >> 16 & 0170000) === 0120000, 422, 'Package symlinks are not allowed.');
                if (! str_ends_with($name, '/')) {
                    abort_unless(in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['html', 'htm', 'js', 'css', 'json', 'xml', 'xsd', 'txt', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'mp3', 'mp4', 'ogg', 'woff', 'woff2', 'ttf', 'pdf']), 422, 'Unsupported package file type.');
                }
            }
            $manifest = $zip->getFromName('imsmanifest.xml');
            abort_unless($manifest && ! preg_match('/<!DOCTYPE|<!ENTITY/i', $manifest), 422, 'A root imsmanifest.xml is required.');
            $xml = simplexml_load_string($manifest, \SimpleXMLElement::class, LIBXML_NONET);
            abort_unless($xml, 422, 'Invalid manifest.');
            $versions = $xml->xpath('//*[local-name()="schemaversion"]');
            abort_if(isset($versions[0]) && (string) $versions[0] !== '1.2', 422, 'Only SCORM 1.2 packages are supported.');
            $resources = $xml->xpath('//*[local-name()="resource"]');
            $launchable = collect($resources)->filter(fn ($resource) => (string) $resource['href'] !== '');
            abort_unless($launchable->count() === 1, 422, 'Use a single-launch SCORM package.');
            $sco = $launchable->first();
            $entrypoint = $sco ? (string) $sco['href'] : '';
            abort_unless($entrypoint && ! str_contains($entrypoint, '..') && ! str_contains($entrypoint, ':') && ! str_starts_with($entrypoint, '/') && in_array(strtolower(pathinfo($entrypoint, PATHINFO_EXTENSION)), ['html', 'htm']) && $zip->locateName($entrypoint) !== false, 422, 'Manifest must launch an included HTML resource.');
            $directory = 'packages/'.Str::uuid();
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (! str_ends_with($name, '/')) {
                    Storage::disk('local')->put($directory.'/'.$name, $zip->getFromIndex($i));
                }
            }
            DB::table('learning_packages')->updateOrInsert(['lesson_id' => $lesson->id], ['directory' => $directory, 'entrypoint' => $entrypoint, 'standard' => 'scorm12', 'created_at' => now(), 'updated_at' => now()]);
            $lesson->update(['type' => 'scorm']);
        } finally {
            $zip->close();
        }

        return back()->with('success', 'SCORM package uploaded. Learners can launch this lesson.');
    }

    public function launchToken(User $user, Lesson $lesson): ?array
    {
        $package = DB::table('learning_packages')->where('lesson_id', $lesson->id)->first();
        if (! $package) {
            return null;
        }
        $token = Str::random(64);
        Cache::put('package:'.hash('sha256', $token), ['user_id' => $user->id, 'lesson_id' => $lesson->id], now()->addHours(2));

        return ['url' => route('package.asset', ['package' => $package->id, 'token' => $token, 'path' => $package->entrypoint])];
    }

    public function asset(Request $request, int $package, string $token, string $path): Response|BinaryFileResponse
    {
        $record = DB::table('learning_packages')->find($package);
        $access = Cache::get('package:'.hash('sha256', $token));
        $user = $access ? User::find($access['user_id']) : null;
        $lesson = $record ? Lesson::find($record->lesson_id) : null;
        abort_unless($record && $user?->is_active && $lesson && $access['lesson_id'] === $lesson->id && $user->canAccessCourse($lesson->course), 403);
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, ':') || str_starts_with($path, '/'), 404);
        $file = Storage::disk('local')->path($record->directory.'/'.$path);
        abort_unless(is_file($file), 404);
        $headers = ['Content-Security-Policy' => "sandbox allow-scripts; default-src 'self' data: blob: https:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; style-src 'self' 'unsafe-inline' https:; connect-src 'self';", 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff', 'Access-Control-Allow-Origin' => '*', 'Cache-Control' => 'private, no-store'];
        if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['html', 'htm'])) {
            $state = DB::table('learning_statements')->where('user_id', $user->id)->where('lesson_id', $lesson->id)->latest('id')->value('statement');
            $state = $state ? json_decode($state, true)['context']['extensions']['https://futuregenius.app/scorm/state'] ?? [] : [];
            $bridge = view('workspace.scorm-api', ['state' => $state, 'user' => $user])->render();

            return response($bridge.file_get_contents($file), 200, $headers + ['Content-Type' => 'text/html; charset=UTF-8']);
        }
        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'js' => 'text/javascript', 'css' => 'text/css', 'svg' => 'image/svg+xml', default => mime_content_type($file)
        };

        return response()->file($file, $headers + ['Content-Type' => $mime]);
    }

    public function statement(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        abort_unless($lesson->course_id === $course->id && $request->user()->role === 'student' && $request->user()->canAccessCourse($course), 403);
        $data = $request->validate(['status' => 'required|in:incomplete,completed,passed,failed', 'state' => 'nullable|array|max:100', 'state.*' => 'nullable|string|max:8000']);
        $id = (string) Str::uuid();
        $statement = ['id' => $id, 'actor' => ['objectType' => 'Agent', 'account' => ['homePage' => config('app.url'), 'name' => (string) $request->user()->id]], 'verb' => ['id' => 'http://adlnet.gov/expapi/verbs/'.(in_array($data['status'], ['completed', 'passed']) ? 'completed' : 'experienced')], 'object' => ['objectType' => 'Activity', 'id' => route('learning.lesson', [$course, $lesson])], 'result' => ['completion' => in_array($data['status'], ['completed', 'passed'])], 'context' => ['extensions' => ['https://futuregenius.app/scorm/state' => $data['state'] ?? []]], 'timestamp' => now()->toIso8601String()];
        DB::table('learning_statements')->insert(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id, 'statement_id' => $id, 'statement' => json_encode($statement), 'created_at' => now()]);
        if (in_array($data['status'], ['completed', 'passed'])) {
            app(LearningProgressService::class)->complete($request->user(), $course, $lesson);
        }

        return response()->json(['id' => $id, 'saved' => true]);
    }
}
