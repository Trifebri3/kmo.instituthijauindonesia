<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\Organization;
use App\Models\TeamInvitation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KmoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_end_to_end_centralized_request_to_completion_gate(): void
    {
        // 1. Public Request (tanpa login)
        $resp = $this->post('/request', [
            'requester_name' => 'Koordinator Lapangan',
            'requester_email' => 'korlap@gmail.com',
            'requester_whatsapp' => '081234567890',
            'source_unit' => 'Program Civic Education',
            'content_type' => 'Publikasi Kegiatan',
            'title' => 'Peluncuran Beasiswa Hijau 2026',
            'description' => 'Butuh carousel IG dan artikel web.',
            'justification' => 'Pembukaan pendaftaran batch baru.',
            'output_type' => 'publication_required',
            'output_format' => 'Instagram Carousel',
            'urgency' => 'high',
        ]);

        $req = ContentRequest::firstOrFail();
        $resp->assertRedirect('/track?code=' . $req->request_code);
        $this->get('/track?code=' . $req->request_code)->assertStatus(200)->assertSee('Peluncuran Beasiswa Hijau 2026');

        // 2. Super Admin (dti@instituthijauindonesia.or.id) Approve & Route ke Tim Media IHI
        $dti = User::where('email', 'dti@instituthijauindonesia.or.id')->firstOrFail();
        $staff = User::where('email', 'tri@instituthijauindonesia.or.id')->firstOrFail();
        $mediaOrg = Organization::where('slug', 'tim-media-ihi')->firstOrFail();

        $this->actingAs($staff)->get('/admin')->assertStatus(403);
        $this->actingAs($dti)->get('/admin')->assertStatus(200)->assertSee($req->request_code);

        $this->actingAs($dti)->post("/admin/requests/{$req->id}/approve", [
            'organization_ids' => [$mediaOrg->id],
            'review_notes' => 'Prioritaskan minggu ini.',
        ])->assertRedirect();

        $this->assertSame('distributed', $req->fresh()->status);
        $content = Content::firstOrFail();
        $this->assertSame('assigned', $content->status);

        // 3. Undang kontributor eksternal (@gmail.com) & terima undangan
        $this->actingAs($staff)->post("/teams/{$mediaOrg->id}/invite", [
            'email' => 'desainer.luar@gmail.com',
            'roles' => ['designer', 'editor'],
        ])->assertRedirect();

        $invitation = TeamInvitation::where('email', 'desainer.luar@gmail.com')->firstOrFail();
        $this->post("/invitations/{$invitation->token}", [
            'name' => 'Desainer Eksternal',
            'whatsapp' => '081999888777',
            'password' => 'Secret123',
        ])->assertRedirect("/teams/{$mediaOrg->id}");

        $externalUser = User::where('email', 'desainer.luar@gmail.com')->firstOrFail();

        // 4. Delegasi Tugas (Multi-PIC) + Produksi + QC
        $this->actingAs($staff)->post("/contents/{$content->id}/tasks", [
            'title' => 'Desain Visual Carousel',
            'assigned_to' => $externalUser->id,
            'role_type' => 'designer',
            'priority' => 'high',
            'is_primary_pic' => 1,
        ])->assertRedirect();

        $this->actingAs($externalUser)->post("/contents/{$content->id}/production", [
            'script_text' => 'Slide 1-5 copy',
            'caption_text' => 'Ayo daftar Beasiswa Hijau 2026!',
            'design_url' => 'https://drive.google.com/file/d/abc',
            'action_type' => 'submit_qc',
        ])->assertRedirect();

        $this->assertSame('submitted', $content->fresh()->status);

        $this->actingAs($staff)->post("/contents/{$content->id}/qc", [
            'decision' => 'approve',
            'comment' => 'Sudah sesuai standar visual IHI.',
        ])->assertRedirect();

        $this->assertSame('qc_approved', $content->fresh()->status);

        // 5. Completion Gate: gagal Completed jika bukti publikasi belum lengkap
        $this->actingAs($staff)->post("/contents/{$content->id}/evidence", [
            'complete_now' => 1,
        ])->assertSessionHas('error');

        $this->assertNotEquals('completed', $content->fresh()->status);

        // Setelah melampirkan link publikasi & link file bukti -> berhasil Completed
        $this->actingAs($staff)->post("/contents/{$content->id}/evidence", [
            'publication_url' => 'https://instagram.com/p/xyz123',
            'final_file_url' => 'https://drive.google.com/file/d/bukti',
            'complete_now' => 1,
        ])->assertSessionHas('success');

        $this->assertSame('completed', $content->fresh()->status);

        // 6. Real-Time App Notification + Email Notification
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $dti->id,
            'type' => 'request_new',
        ]);
        $this->actingAs($dti)
            ->getJson('/api/notifications/unread')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);
    }
}
