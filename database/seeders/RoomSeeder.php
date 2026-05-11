<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rooms = [
            ['code' => 'LAB-1', 'name' => 'Computer Lab 1', 'capacity' => 30],
            ['code' => 'LAB-2', 'name' => 'Computer Lab 2', 'capacity' => 30],
            ['code' => 'LAB-3', 'name' => 'Networking Lab', 'capacity' => 25],
            ['code' => 'LH-101', 'name' => 'Lecture Hall 1', 'capacity' => 60],
            ['code' => 'LH-102', 'name' => 'Lecture Hall 2', 'capacity' => 60],
        ];

        foreach ($rooms as $room) {
            \App\Models\Room::firstOrCreate(
                ['code' => $room['code']],
                [
                    'name' => $room['name'],
                    'capacity' => $room['capacity'],
                    'type' => str_contains(strtolower($room['name']), 'lab') ? 'lab' : 'classroom'
                ]
            );
        }
    }
}
