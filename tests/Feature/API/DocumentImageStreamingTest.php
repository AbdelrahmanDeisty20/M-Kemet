<?php

namespace Tests\Feature\API;

use App\Models\Document;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentImageStreamingTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_candidate_public_and_private_document_images_stream_cleanly_from_api_urls(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $candidate = User::create([
            'name'      => 'خالد سمير',
            'email'     => 'khaled@example.com',
            'phone'     => '+201055555555',
            'user_type' => 'candidate',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id' => $candidate->id,
            'status'  => 'approved',
        ]);

        $photoPath = UploadedFile::fake()->image('avatar.jpg', 100, 100)->store('documents/personal_photos', 'public');
        $idPath = UploadedFile::fake()->image('national_id.jpg', 200, 150)->store('documents/national_ids', 'private');
        $cvPath = UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')->store('documents/cvs', 'private');

        $photoDoc = Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'personal_photo',
            'file_path'     => $photoPath,
            'disk'          => 'public',
            'is_approved'   => true,
        ]);

        $idDoc = Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'national_id',
            'file_path'     => $idPath,
            'disk'          => 'private',
            'is_approved'   => true,
        ]);

        $cvDoc = Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'cv',
            'file_path'     => $cvPath,
            'disk'          => 'private',
            'is_approved'   => true,
        ]);

        // List endpoint returns streamable profile_photo URL (never /storage/...)
        $listRes = $this->getJson('/api/job-seekers');
        $listRes->assertOk();

        $card = collect($listRes->json('data'))->firstWhere('id', $candidate->id);
        $this->assertNotNull($card);
        $this->assertStringContainsString("/documents/{$photoDoc->id}/file", $card['profile_photo']);
        $this->assertStringNotContainsString('/storage/documents/', $card['profile_photo']);

        // Detail endpoint returns streamable URLs for personal_photo, national_id image, and CV
        $detailRes = $this->getJson("/api/job-seekers/{$profile->id}");
        $detailRes->assertOk();

        $detail = $detailRes->json('data.candidate');
        $imagesById = collect($detail['all_document_images'])->keyBy('id');
        $docsById = collect($detail['documents'])->keyBy('id');

        $this->assertStringContainsString("/documents/{$photoDoc->id}/file", $imagesById[$photoDoc->id]['url']);
        $this->assertStringContainsString("/documents/{$idDoc->id}/file", $imagesById[$idDoc->id]['url']);
        $this->assertStringContainsString("/documents/{$cvDoc->id}/file", $docsById[$cvDoc->id]['url']);
        $this->assertStringNotContainsString('/storage/documents/', $imagesById[$idDoc->id]['url']);

        // Every returned URL streams directly without authentication (like mobile Image.network / browser)
        $this->get($card['profile_photo'])->assertOk();
        $this->get($imagesById[$idDoc->id]['url'])->assertOk();
        $this->get($docsById[$cvDoc->id]['url'])->assertOk();
    }

    public function test_unapproved_private_document_uses_signed_url_and_blocks_unsigned_guest_access(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $candidate = User::create([
            'name'      => 'نور محمود',
            'email'     => 'nour@example.com',
            'phone'     => '+201066666666',
            'user_type' => 'candidate',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        UserProfile::create([
            'user_id' => $candidate->id,
            'status'  => 'pending',
        ]);

        $token = $candidate->createToken('test')->plainTextToken;

        $uploadRes = $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'national_id',
            'file'          => UploadedFile::fake()->image('id_front.jpg', 200, 150),
        ]);

        $uploadRes->assertOk();
        $docId = $uploadRes->json('data.document.id');
        $returnedUrl = $uploadRes->json('data.document.url');

        $this->assertStringContainsString("/documents/{$docId}/file", $returnedUrl);
        $this->assertStringContainsString('signature=', $returnedUrl);
        $this->assertStringNotContainsString('/storage/documents/', $returnedUrl);

        // Simulate fresh anonymous HTTP requests (remove persisted Bearer header and cached guard)
        $this->withoutToken();
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // Signed URL works directly without Bearer token (for candidate preview / Image.network)
        $this->get($returnedUrl)->assertOk();

        // Stripped unsigned URL is forbidden to anonymous guests
        $this->get("/documents/{$docId}/file")->assertForbidden();

        // Owner with Sanctum token can view directly on both public & candidate API routes
        $this->withToken($token)->get("/documents/{$docId}/file")->assertOk();
        $this->withToken($token)->get("/api/candidate/documents/{$docId}/file")->assertOk();
    }

    public function test_candidate_can_upload_images_in_any_format_such_as_webp_heic_or_bmp(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $candidate = User::create([
            'name'      => 'ياسين طارق',
            'email'     => 'yassin.docs@example.com',
            'phone'     => '+201077777771',
            'user_type' => 'candidate',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        UserProfile::create([
            'user_id' => $candidate->id,
            'status'  => 'pending',
        ]);

        $token = $candidate->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'national_id',
            'file'          => UploadedFile::fake()->create('national_id.webp', 120, 'image/webp'),
        ])->assertOk()->assertJsonPath('status', true);

        $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'passport',
            'file'          => UploadedFile::fake()->create('passport.heic', 150, 'image/heic'),
        ])->assertOk()->assertJsonPath('status', true);

        $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'personal_photo',
            'file'          => UploadedFile::fake()->create('avatar.bmp', 100, 'image/bmp'),
        ])->assertOk()->assertJsonPath('status', true);

        $docs = Document::where('user_id', $candidate->id)->get();
        $this->assertCount(3, $docs);
        $this->assertTrue($docs->every(fn (Document $doc) => $doc->is_image));

        $this->withToken($token)->postJson('/api/candidate/video', [
            'video'            => UploadedFile::fake()->create('intro.mkv', 500, 'video/x-matroska'),
            'duration_seconds' => 45,
        ])->assertOk()->assertJsonPath('status', true);
    }
}
