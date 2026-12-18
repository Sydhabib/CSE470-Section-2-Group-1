<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@campussphere.edu'],
            [
                'name' => 'Campus Admin',
                'student_id' => null,
                'password' => 'password123',
                'role' => 'admin',
                'is_suspended' => false,
                'flag_reason' => null,
            ]
        );

        $student = User::updateOrCreate(
            ['email' => 'habib@campussphere.edu'],
            [
                'name' => 'Syed MD. Habibul Bashar',
                'student_id' => '22201321',
                'password' => 'password123',
                'role' => 'student',
                'is_suspended' => false,
                'flag_reason' => null,
            ]
        );

        $faculty = User::updateOrCreate(
            ['email' => 'faculty@campussphere.edu'],
            [
                'name' => 'Dr. Arif Rahman',
                'student_id' => null,
                'password' => 'password123',
                'role' => 'faculty',
                'is_suspended' => false,
                'flag_reason' => null,
            ]
        );

        $tutor = User::updateOrCreate(
            ['email' => 'tutor@campussphere.edu'],
            [
                'name' => 'Nusrat Jahan',
                'student_id' => '21301045',
                'password' => 'password123',
                'role' => 'tutor',
                'is_suspended' => false,
                'flag_reason' => null,
            ]
        );

        $room1 = Room::updateOrCreate(
            ['room_code' => '10A-05C'],
            [
                'building' => 'Academic Block A',
                'room_type' => 'classroom',
                'capacity' => 45,
                'is_active' => true,
            ]
        );

        $room2 = Room::updateOrCreate(
            ['room_code' => '09B-12L'],
            [
                'building' => 'Engineering Lab Tower',
                'room_type' => 'lab',
                'capacity' => 35,
                'is_active' => true,
            ]
        );

        $room3 = Room::updateOrCreate(
            ['room_code' => '04C-01A'],
            [
                'building' => 'Main Auditorium Wing',
                'room_type' => 'auditorium',
                'capacity' => 250,
                'is_active' => true,
            ]
        );

        Room::updateOrCreate(
            ['room_code' => '07A-08C'],
            [
                'building' => 'Academic Block A',
                'room_type' => 'classroom',
                'capacity' => 40,
                'is_active' => false,
            ]
        );

        $today = now()->toDateString();

        RoomBooking::firstOrCreate(
            [
                'room_id' => $room1->id,
                'booking_date' => $today,
                'start_time' => '11:00:00',
            ],
            [
                'booked_by' => $faculty->id,
                'course_or_event' => 'CSE470-02 Software Engineering',
                'end_time' => '12:20:00',
                'status' => 'confirmed',
            ]
        );

        RoomBooking::firstOrCreate(
            [
                'room_id' => $room2->id,
                'booking_date' => $today,
                'start_time' => '14:00:00',
            ],
            [
                'booked_by' => $tutor->id,
                'course_or_event' => 'CSE461 Robotics Lab Session',
                'end_time' => '16:50:00',
                'status' => 'confirmed',
            ]
        );
        $this->call(CampusDemoSeeder::class);
    }
}
