<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dti = User::updateOrCreate(
            ['email' => 'dti@instituthijauindonesia.or.id'],
            [
                'name' => 'Direktorat Teknologi Informasi IHI',
                'password' => Hash::make('IHIDti2026!'),
                'role' => 'super_admin',
                'job_title' => 'Super Admin & Central Management',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@instituthijauindonesia.or.id'],
            [
                'name' => 'Super Admin Media IHI',
                'password' => Hash::make('IHIAdmin2026!'),
                'role' => 'super_admin',
                'job_title' => 'Central Approval & Routing',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'tri@instituthijauindonesia.or.id'],
            [
                'name' => 'Tri Febriansah',
                'password' => Hash::make('IHIStaff2026!'),
                'role' => 'admin_team',
                'job_title' => 'Koordinator Produksi & Media',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $orgs = [
            ['name' => 'Tim Media IHI', 'slug' => 'tim-media-ihi', 'type' => 'tim_khusus', 'description' => 'Tim produksi media terpusat (Copywriter, Editor, Designer, Publisher).'],
            ['name' => 'Program Civic Education', 'slug' => 'program-civic-education', 'type' => 'program', 'description' => 'Workspace konten dan publikasi Program Civic Education.'],
            ['name' => 'Program Green Leadership', 'slug' => 'program-green-leadership', 'type' => 'program', 'description' => 'Workspace konten dan publikasi Program Green Leadership.'],
            ['name' => 'Divisi Komunikasi & Publikasi', 'slug' => 'divisi-komunikasi', 'type' => 'divisi', 'description' => 'Pengelolaan komunikasi kelembagaan dan siaran pers.'],
        ];

        foreach ($orgs as $orgData) {
            $org = Organization::updateOrCreate(['slug' => $orgData['slug']], $orgData);

            OrganizationMember::updateOrCreate(
                ['organization_id' => $org->id, 'user_id' => $dti->id],
                ['roles' => ['reviewer', 'editor'], 'is_team_admin' => true, 'is_active' => true]
            );
        }

        $mediaOrg = Organization::where('slug', 'tim-media-ihi')->first();
        if ($mediaOrg) {
            OrganizationMember::updateOrCreate(
                ['organization_id' => $mediaOrg->id, 'user_id' => $staff->id],
                ['roles' => ['copywriter', 'editor', 'designer', 'publisher'], 'is_team_admin' => true, 'is_active' => true]
            );
        }
    }
}
