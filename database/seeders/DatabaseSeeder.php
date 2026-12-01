<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        User::updateOrCreate(['email' => 'admin@campussphere.edu'], [
            'name' => 'Campus Admin',
            'student_id' => 'ADM-001',
            'password' => $password,
            'role' => 'admin',
            'is_suspended' => false,
        ]);

        User::updateOrCreate(['email' => 'nazmul.islam@campussphere.edu'], [
            'name' => 'Nazmul Islam',
            'student_id' => 'FAC-470',
            'password' => $password,
            'role' => 'faculty',
            'is_suspended' => false,
        ]);

        User::updateOrCreate(['email' => 'habib@campussphere.edu'], [
            'name' => 'Syed MD. Habibul Bashar',
            'student_id' => '22201739',
            'password' => $password,
            'role' => 'student',
            'is_suspended' => false,
        ]);

        User::updateOrCreate(['email' => 'farzana@campussphere.edu'], [
            'name' => 'Farzana Rahman Prity',
            'student_id' => '23301614',
            'password' => $password,
            'role' => 'student',
            'is_suspended' => false,
        ]);

        User::updateOrCreate(['email' => 'ornob@campussphere.edu'], [
            'name' => 'Dilsad Reza Ornob',
            'student_id' => '22299159',
            'password' => $password,
            'role' => 'tutor',
            'is_suspended' => false,
        ]);

        User::updateOrCreate(['email' => 'mouly@campussphere.edu'], [
            'name' => 'Nazifa Islam Mouly',
            'student_id' => '21201608',
            'password' => $password,
            'role' => 'faculty',
            'is_suspended' => false,
        ]);

        $rooms = [
            ['room_code' => '09B-12C', 'building' => 'Academic Building', 'room_type' => 'classroom', 'capacity' => 45, 'is_active' => true],
            ['room_code' => '07A-04L', 'building' => 'Engineering Block', 'room_type' => 'lab', 'capacity' => 35, 'is_active' => true],
            ['room_code' => 'AUD-01', 'building' => 'Main Auditorium', 'room_type' => 'auditorium', 'capacity' => 250, 'is_active' => true],
        ];

        foreach ($rooms as $room) {
            DB::table('rooms')->updateOrInsert(
                ['room_code' => $room['room_code']],
                array_merge($room, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
