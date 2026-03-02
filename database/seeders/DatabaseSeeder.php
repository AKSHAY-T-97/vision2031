<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaults = [
            // [
            //     'name' => 'Summit Invite Lead',
            //     'email' => 'invite@ai-impact-summit.test',
            //     'mobile' => '9999000001',
            //     'user_type' => 'inviter',
            // ],
            // [
            //     'name' => 'Registration Reports',
            //     'email' => 'reports@ai-impact-summit.test',
            //     'mobile' => '9999000002',
            //     'user_type' => 'report',
            // ],
            // [
            //     'name' => 'Onsite Verification',
            //     'email' => 'verify@ai-impact-summit.test',
            //     'mobile' => '9999000003',
            //     'user_type' => 'verifier',
            // ],
            // [
            //     'name' => 'Gate Scanner',
            //     'email' => 'scanner@ai-impact-summit.test',
            //     'mobile' => '9999000004',
            //     'user_type' => 'scanner',
            // ],
        ];

        foreach ($defaults as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => Hash::make('Summit@2026'),
                    'status' => User::STATUS_ACTIVE,
                ])
            );
        }
    }
}
