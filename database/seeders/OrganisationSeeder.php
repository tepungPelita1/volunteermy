<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Two made-up organisations for the demo: one waiting for review, one approved. Password: password
class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        $demo = [
            ['pending@volunteermy.test', 'Aina', 'Kelab Komuniti Contoh', 'ros', 'DEMO-ROS-0001', 'pending'],
            ['org@volunteermy.test', 'Farid', 'Yayasan Contoh Harapan', 'ssm', 'DEMO-SSM-0002', 'approved'],
        ];

        foreach ($demo as [$email, $contact, $name, $type, $number, $status]) {
            if (User::where('email', $email)->exists()) {
                continue;     // safe to run twice
            }

            $path = "certificates/{$number}.pdf";
            Storage::disk('local')->put($path, file_get_contents(database_path('seeders/files/sample-certificate.pdf')));

            User::factory()->create(['name' => $contact, 'email' => $email, 'role' => 'organisation'])
                ->organisation()->create([
                    'name' => $name,
                    'registration_type' => $type,
                    'registration_no' => $number,
                    'certificate_path' => $path,
                    'phone' => '03-0000 0000',
                    'description' => 'Made-up organisation for the demo.',
                    'status' => $status,
                    'reviewed_at' => $status === 'approved' ? now() : null,
                ]);
        }
    }
}
