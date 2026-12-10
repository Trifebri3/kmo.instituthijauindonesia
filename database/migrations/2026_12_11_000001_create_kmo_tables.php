<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('contributor')->after('email'); // super_admin, admin_team, contributor
            }
            if (!Schema::hasColumn('users', 'whatsapp')) {
                $table->string('whatsapp', 30)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'job_title')) {
                $table->string('job_title', 120)->nullable()->after('whatsapp');
            }
            if (!Schema::hasColumn('users', 'avatar_url')) {
                $table->text('avatar_url')->nullable()->after('job_title');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('avatar_url');
            }
        });

        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->default('unit'); // institusi, bidang, divisi, program, unit, tim_khusus
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('roles')->nullable(); // copywriter, editor, designer, social_media, publisher, dokumentator, reviewer
            $table->boolean('is_team_admin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('email')->index();
            $table->json('roles')->nullable();
            $table->boolean('is_team_admin')->default(false);
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('content_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name');
            $table->string('requester_email')->index();
            $table->string('requester_whatsapp', 30);
            $table->string('source_unit');
            $table->string('content_type');
            $table->string('title');
            $table->text('description');
            $table->text('justification');
            $table->string('publication_goal')->nullable();
            $table->string('target_audience')->nullable();
            $table->json('platforms')->nullable();
            $table->string('output_type')->default('publication_required'); // publication_required, production_only
            $table->string('output_format')->nullable(); // Instagram Feed, Reels, Poster, dll.
            $table->date('target_publish_date')->nullable();
            $table->string('urgency')->default('normal'); // low, normal, high, urgent
            $table->text('reference_url')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('status')->default('new')->index(); // new, under_review, revision_needed, approved, rejected, distributed
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('content_code', 32)->unique();
            $table->foreignId('content_request_id')->constrained('content_requests')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('title');
            $table->string('output_type')->default('publication_required'); // publication_required, production_only
            $table->string('output_format')->nullable();
            $table->json('platforms')->nullable();
            $table->date('target_publish_date')->nullable();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->longText('script_text')->nullable();
            $table->longText('caption_text')->nullable();
            $table->text('design_url')->nullable();
            $table->text('final_file_url')->nullable();
            $table->string('final_file_path')->nullable();
            $table->text('publication_url')->nullable();
            $table->string('publication_screenshot_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('status')->default('assigned')->index(); // assigned, in_progress, submitted, qc_revision, qc_approved, published, evidence_uploaded, completed
            $table->text('completion_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('content_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->string('role_type'); // copywriter, editor, designer, social_media, publisher, dokumentator, reviewer
            $table->boolean('is_primary_pic')->default(false);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('deadline')->nullable();
            $table->string('priority')->default('normal');
            $table->string('status')->default('assigned')->index(); // assigned, in_progress, submitted, revision, approved, completed
            $table->text('submission_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action'); // submitted, revision_requested, qc_approved, evidence_submitted, completed
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('action');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('content_tasks');
        Schema::dropIfExists('contents');
        Schema::dropIfExists('content_requests');
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organizations');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'whatsapp', 'job_title', 'avatar_url', 'is_active']);
        });
    }
};
