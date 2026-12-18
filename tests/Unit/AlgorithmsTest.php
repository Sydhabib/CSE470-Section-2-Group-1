<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Services\ExamEngine;
use App\Services\PhotoHasher;
use App\Services\SeatPlanGenerator;
use App\Services\SimilarityService;
use App\Services\TransitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlgorithmsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true; // the first test class to migrate must seed, later classes reuse the database

    // F25: Nazifa's example: key A,B,C (10 pts), student picks A,B,D -> (2 - 0.5) / 3 = 0.5 -> 5 points
    public function test_multi_select_partial_credit(): void
    {
        $q = new Question(['question_type' => 'multi_select', 'max_points' => 10, 'correct_answer' => ['value' => ['A', 'B', 'C']]]);
        [$pts] = ExamEngine::gradeObjective($q, ['A', 'B', 'D']);
        $this->assertEquals(5.0, $pts);
        [$pts] = ExamEngine::gradeObjective($q, ['D']);
        $this->assertEquals(0.0, $pts);
    }

    public function test_mcq_ignores_case_and_spaces(): void
    {
        $q = new Question(['question_type' => 'mcq', 'max_points' => 5, 'correct_answer' => ['value' => 'Sprint Review']]);
        $this->assertEquals(5.0, ExamEngine::gradeObjective($q, ' sprint review ')[0]);
    }

    // F26: perfect answer scores full, empty scores 0
    public function test_written_answer_scoring(): void
    {
        $q = new Question(['question_type' => 'short_answer', 'max_points' => 10, 'correct_answer' => ['value' => 'Ensure a class has only one instance with a global access point'], 'rubric_keywords' => ['one instance', 'global', 'access']]);
        $this->assertEquals(10.0, ExamEngine::evaluateSubjective($q, 'Ensure a class has only one instance with a global access point')[0]);
        $this->assertEquals(0.0, ExamEngine::evaluateSubjective($q, '')[0]);
        $this->assertLessThan(5, ExamEngine::evaluateSubjective($q, 'It is a pattern')[0]);
    }

    // F29: renamed variables are still caught
    public function test_code_similarity_survives_renaming(): void
    {
        $a = "def fact(n):\n  if n <= 1:\n    return 1\n  return n * fact(n - 1)";
        $b = "def factorial(x):  # mine\n  if x <= 1:\n    return 1\n  return x * factorial(x - 1)";
        $this->assertGreaterThan(0.9, SimilarityService::compare($a, $b, true)['score']);
        $c = "def f(k):\n  r = 1\n  for i in range(2, k + 1):\n    r *= i\n  return r";
        $this->assertLessThan(0.6, SimilarityService::compare($a, $c, true)['score']);
    }

    // F11
    public function test_photo_hash_distance(): void
    {
        $this->assertSame(0, PhotoHasher::distance('ffff0000ffff0000', 'ffff0000ffff0000'));
        $this->assertSame(1, PhotoHasher::distance('ffff0000ffff0000', 'ffff0000ffff0001'));
        $this->assertSame(64, PhotoHasher::distance('0000000000000000', 'ffffffffffffffff'));
    }

    // F35: no two neighbours from the same course
    public function test_seat_plan_neighbours_differ(): void
    {
        $groups = ['A' => array_map(fn ($i) => "A-$i", range(1, 20)), 'B' => array_map(fn ($i) => "B-$i", range(1, 20))];
        $plan = SeatPlanGenerator::generate($groups, [['code' => 'R1', 'capacity' => 30], ['code' => 'R2', 'capacity' => 30]], 6);
        $this->assertSame(0, $plan['unseated']);
        foreach ($plan['rooms'] as $room) {
            foreach ($room['grid'] as $row) {
                for ($c = 1; $c < count($row); $c++) {
                    if ($row[$c] && $row[$c - 1]) {
                        $this->assertNotSame($row[$c]['course'], $row[$c - 1]['course']);
                    }
                }
            }
        }
    }

    // F44 helper: Uttara to Merul Badda is about 11 km in a straight line
    public function test_haversine(): void
    {
        $km = TransitService::haversineKm(23.8740, 90.4007, 23.7730, 90.4254);
        $this->assertEqualsWithDelta(11.5, $km, 0.6);
    }
}
