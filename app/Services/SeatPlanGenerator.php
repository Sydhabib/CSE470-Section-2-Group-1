<?php

namespace App\Services;

// F35: seats students of several courses so that no two students of the same course sit side by side.
// Columns take courses in turn (A B A B ...), rows fill front to back; a free seat is left empty
// rather than putting the same course next to itself.
class SeatPlanGenerator
{
    // $groups: ['CSE470' => ['CSE470-01-001', ...], ...]; $rooms: [['code' => '10A-05C', 'capacity' => 45], ...]
    public static function generate(array $groups, array $rooms, int $cols = 6): array
    {
        $queues = array_map(fn ($list) => array_values($list), $groups);
        $codes = array_keys($queues);
        $result = ['rooms' => [], 'unseated' => 0];
        foreach ($rooms as $room) {
            $rows = (int) ceil($room['capacity'] / $cols);
            $grid = [];
            $seated = 0;
            for ($r = 0; $r < $rows; $r++) {
                for ($c = 0; $c < $cols; $c++) {
                    if ($r * $cols + $c >= $room['capacity']) {
                        $grid[$r][$c] = null;
                        continue;
                    }
                    $left = $c > 0 ? ($grid[$r][$c - 1]['course'] ?? null) : null;
                    $front = $r > 0 ? ($grid[$r - 1][$c]['course'] ?? null) : null;
                    $pick = null;
                    // preferred course for this column, then any other course that is not the left neighbour
                    $order = $codes ? array_merge(array_slice($codes, $c % count($codes)), array_slice($codes, 0, $c % count($codes))) : [];
                    foreach ($order as $code) {
                        if (!empty($queues[$code]) && $code !== $left && (count($codes) < 3 || $code !== $front)) {
                            $pick = $code;
                            break;
                        }
                    }
                    if ($pick === null) {
                        $grid[$r][$c] = null;
                        continue;
                    }
                    $grid[$r][$c] = ['course' => $pick, 'student' => array_shift($queues[$pick])];
                    $seated++;
                }
            }
            $result['rooms'][] = ['code' => $room['code'], 'capacity' => $room['capacity'], 'cols' => $cols, 'rows' => $rows, 'seated' => $seated, 'grid' => $grid];
        }
        $result['unseated'] = array_sum(array_map('count', $queues));
        return $result;
    }
}
