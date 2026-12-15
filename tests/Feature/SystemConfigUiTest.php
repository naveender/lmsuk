<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can view upgraded system configurations hub with all sections and controls', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_sc_ui']);

    $this->actingAs($admin)
        ->get(route('admin.system-configs.index'))
        ->assertStatus(200)
        ->assertSee('System Configurations')
        ->assertSee('SMTP Mail Delivery Settings')
        ->assertSee('Wasabi Cloud Storage Settings')
        ->assertSee('Amazon S3 Storage Settings')
        ->assertSee('Global Application Settings')
        ->assertSee('btnTestSmtp')
        ->assertSee('btnTestWasabi')
        ->assertSee('btnTestS3')
        ->assertSee('data-toggle-secret="smtp_password"', false)
        ->assertSee('data-toggle-secret="wasabi_secret"', false)
        ->assertSee('data-toggle-secret="s3_secret"', false)
        ->assertSee('max_upload_size_range');
});

test('system configurations page surfaces validation errors and preserves old input', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_sc_val']);

    $response = $this->actingAs($admin)
        ->from(route('admin.system-configs.index'))
        ->followingRedirects()
        ->post(route('admin.system-configs.update'), [
            'wasabi_bucket' => 'my-unsaved-bucket',
            'wasabi_endpoint' => 'http://127.0.0.1/private',
            'max_upload_size' => 99999,
        ]);

    $response->assertStatus(200)
        ->assertSee('Please review the highlighted configuration fields:')
        ->assertSee('my-unsaved-bucket');
});

test('non-admin users are blocked from system configurations', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'student_sc_blocked']);

    $this->actingAs($student)
        ->get(route('admin.system-configs.index'))
        ->assertStatus(403);
});
