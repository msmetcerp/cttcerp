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
        $rooms = [];

        // MAIN BUILDING HAVING LAB 1 TO LAB 30
        for ($i = 1; $i <= 30; $i++) {
            $rooms[] = [
                'code' => 'LAB-' . $i,
                'name' => 'Lab ' . $i . ' (Main Building)',
                'capacity' => 30,
            ];
        }

        // ELECTRONICS BLOCK HAVING EB-1 TO EB-30
        for ($i = 1; $i <= 30; $i++) {
            $rooms[] = [
                'code' => 'EB-' . $i,
                'name' => 'Electronics Block ' . $i,
                'capacity' => 30,
            ];
        }

        // DDUGKY HAVING DDU-31 TO DDU-37
        for ($i = 31; $i <= 37; $i++) {
            $rooms[] = [
                'code' => 'DDU-' . $i,
                'name' => 'DDUGKY ' . $i,
                'capacity' => 30,
            ];
        }

        foreach ($rooms as $room) {
            \App\Models\Room::firstOrCreate(
                ['code' => $room['code']],
                [
                    'name' => $room['name'],
                    'capacity' => $room['capacity'],
                    'type' => 'lab'
                ]
            );
        }
    }
}
