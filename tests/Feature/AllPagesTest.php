<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Opens every GET page (with real ids from the demo data) as each role and expects no server error.
class AllPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function pages(): array
    {
        $first = fn ($model) => $model::query()->value('id');
        $params = [
            'user' => $first(User::class), 'resource' => $first(\App\Models\Resource::class), 'rental' => $first(\App\Models\Rental::class),
            'tutor' => $first(\App\Models\TutorProfile::class), 'exam' => $first(\App\Models\Exam::class), 'attempt' => $first(\App\Models\ExamAttempt::class),
            'session' => $first(\App\Models\AttendanceSession::class), 'token' => \App\Models\AttendanceSession::query()->value('token'),
            'type' => 'rental', 'id' => \App\Models\Message::query()->value('thread_id'),
        ];
        $out = [];
        foreach (Route::getRoutes() as $route) {
            if (!in_array('GET', $route->methods()) || str_starts_with($route->uri(), '_') || in_array($route->getName(), ['logout', 'reports.semester', 'storage.local', 'storage.local.upload'], true)) {
                continue;
            }
            $uri = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]] ?? 1, $route->uri());
            $out[] = '/' . ltrim($uri, '/');
        }
        return array_unique($out);
    }

    public function test_every_page_opens_for_every_role(): void
    {
        $failures = [];
        foreach (['admin@campussphere.edu', 'habib@campussphere.edu', 'faculty@campussphere.edu', 'driver1@campussphere.edu', 'ornob@campussphere.edu'] as $email) {
            $user = User::where('email', $email)->first();
            foreach ($this->pages() as $uri) {
                $status = $this->actingAs($user)->get($uri)->getStatusCode();
                if ($status >= 500) {
                    $failures[] = "{$email} {$uri} -> {$status}";
                }
            }
        }
        $this->assertSame([], $failures);
    }

    public function test_admin_sees_all_56_features_live(): void
    {
        $html = $this->actingAs(User::where('role', 'admin')->first())->get('/dashboard')->getContent();
        $this->assertSame(56, substr_count($html, 'pill pill-live">LIVE'));
    }

    public function test_semester_pdf_downloads(): void
    {
        $res = $this->actingAs(User::where('role', 'admin')->first())->get('/reports/semester');
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }
}
