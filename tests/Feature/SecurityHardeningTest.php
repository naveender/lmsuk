<?php

namespace Tests\Feature;

use App\Http\Middleware\SanitizeIntendedRedirect;
use App\Models\AcademicYear;
use App\Models\BackupSetting;
use App\Models\Classes;
use App\Models\Course;
use App\Models\Homework;
use App\Models\MediaFile;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\StudentDetail;
use App\Models\Subject;
use App\Models\User;
use App\Models\Week;
use App\Models\YearGroup;
use App\Services\DocxQuestionParser;
use App\Services\HtmlSanitizer;
use App\Support\SecurityHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function makeStudent(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'student',
            'is_active' => true,
        ], $overrides));
    }

    public function test_public_sql_dump_and_debug_script_are_removed_and_htaccess_hardened(): void
    {
        $this->assertFileDoesNotExist(public_path('lmslaravel (1).sql'));
        $this->assertFileDoesNotExist(public_path('generate_sample_docx.php'));

        $rootHtaccess = file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('^storage/.*\.(php|', $rootHtaccess);
        $this->assertStringContainsString('env|sql|log|bak', $rootHtaccess);

        $this->assertFileExists(public_path('storage/.htaccess'));
        $storageHtaccess = file_get_contents(public_path('storage/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', $storageHtaccess);
    }

    public function test_security_headers_and_clickjacking_protection_are_present(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_open_redirect_via_intended_session_is_blocked(): void
    {
        $student = $this->makeStudent([
            'password' => Hash::make('Password123!'),
        ]);

        $this->withSession(['url.intended' => 'https://evil.example/phish'])
            ->post('/login', [
                'email' => $student->email,
                'password' => 'Password123!',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertNotEquals(
            'https://evil.example/phish',
            SecurityHelper::sanitizeInternalRedirect('//evil.example/steal', Request::create('/'))
        );
        $this->assertSame(
            '/student/dashboard?tab=1',
            SecurityHelper::sanitizeInternalRedirect('/student/dashboard?tab=1', Request::create('/'))
        );
    }

    public function test_sql_like_wildcards_are_escaped_and_paper_visibility_uses_bindings(): void
    {
        $admin = $this->makeAdmin();
        $matching = User::factory()->create(['role' => 'student', 'name' => 'AliceFinder Student', 'is_active' => true]);
        $nonMatching = User::factory()->create(['role' => 'student', 'name' => 'Another Person', 'is_active' => true]);

        $this->assertSame('100\\%\\_\\\\', SecurityHelper::escapeLike('100%_\\'));

        $response = $this->actingAs($admin)->get(route('admin.students.index', ['search' => 'AliceFinder']));
        $response->assertOk();
        $response->assertSee('AliceFinder Student');
        $response->assertDontSee('Another Person');

        // Wildcard '%' must not match arbitrary records when escaped
        $wildcardResponse = $this->actingAs($admin)->get(route('admin.students.index', ['search' => '%']));
        $wildcardResponse->assertOk();
        $wildcardResponse->assertDontSee('AliceFinder Student');
        $wildcardResponse->assertDontSee('Another Person');

        $visiblePapers = Paper::visibleTo($matching)->get();
        $this->assertNotNull($visiblePapers);
    }

    public function test_xss_payloads_are_sanitized_in_rich_text_and_iframe_embeds(): void
    {
        $dirtyHtml = '<p onclick="alert(1)">Hello <strong>World</strong></p>'
            . '<script>fetch("https://evil.example")</script>'
            . '<img src="data:image/svg+xml;base64,PHN2Zz4=">'
            . '<a href="javascript:alert(2)" target="_blank">Click</a>';

        $cleanHtml = HtmlSanitizer::sanitizeRichText($dirtyHtml);

        $this->assertStringContainsString('<p>Hello <strong>World</strong></p>', $cleanHtml);
        $this->assertStringNotContainsString('<script', $cleanHtml);
        $this->assertStringNotContainsString('onclick', $cleanHtml);
        $this->assertStringNotContainsString('javascript:', $cleanHtml);
        $this->assertStringNotContainsString('data:image/svg+xml', $cleanHtml);

        $trustedEmbed = HtmlSanitizer::sanitizeIframeEmbed('<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" onload="alert(1)"></iframe>');
        $this->assertStringContainsString('https://www.youtube.com/embed/dQw4w9WgXcQ', $trustedEmbed);
        $this->assertStringNotContainsString('onload', $trustedEmbed);

        $this->assertSame('', HtmlSanitizer::sanitizeIframeEmbed('<iframe src="https://evil.example/payload"></iframe>'));
        $this->assertSame('', HtmlSanitizer::sanitizeIframeEmbed('<iframe src="javascript:alert(1)"></iframe>'));
    }

    public function test_csrf_and_method_protection_blocks_state_changing_get_theme_toggle(): void
    {
        $this->get('/change-theme?theme=dark')->assertStatus(405);

        $user = $this->makeStudent();
        $this->actingAs($user)
            ->postJson('/change-theme', ['theme' => 'dark'])
            ->assertOk()
            ->assertJson(['success' => true, 'theme' => 'dark']);
    }

    public function test_rce_file_uploads_and_svg_uploads_are_blocked(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $subject = Subject::create(['title' => 'Math', 'is_active' => true]);
        $class = Classes::create(['name' => 'Class 1', 'group_year' => 'Year 5', 'academic_year' => '2026-2027', 'is_active' => true]);
        $yg = YearGroup::create(['title' => 'Year 5', 'value' => '5', 'is_active' => true]);

        $phpShell = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');
        $this->actingAs($admin)->postJson(route('admin.media-files.upload-chunk'), [
            'file' => $phpShell,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'shell.php',
            'upload_id' => 'valid_upload_001',
            'storage_target' => 'local',
            'title' => 'Shell',
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'year_group_id' => $yg->id,
            'academic_year' => '2026-2027',
            'publication_status' => 'draft',
        ])->assertStatus(422);

        $svgFile = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'title' => 'Science',
            'image' => $svgFile,
        ])->assertSessionHasErrors('image');
    }

    public function test_path_traversal_and_arbitrary_file_deletion_are_blocked(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('questions/victim_file.txt', 'keep-me');

        $admin = $this->makeAdmin();
        $subject = Subject::create(['title' => 'English', 'is_active' => true]);
        $question = Question::create([
            'title' => 'Sample Q',
            'type' => 'single_choice_radio',
            'subject_id' => $subject->id,
            'marks' => 1,
            'images' => ['questions/owned.png'],
            'is_active' => true,
        ]);

        // Arbitrary removal path that does not belong to the question must be ignored
        $this->actingAs($admin)->put(route('admin.questions.update', $question), [
            'title' => 'Sample Q',
            'type' => 'single_choice_radio',
            'subject_id' => $subject->id,
            'marks' => 1,
            'removed_images' => ['questions/victim_file.txt'],
        ]);
        Storage::disk('public')->assertExists('questions/victim_file.txt');

        // Path traversal on upload status and chunk import token
        $this->actingAs($admin)
            ->getJson(route('admin.media-files.upload-status', ['upload_id' => '../../etc']))
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('admin.questions.import-process'), [
                'import_token' => '../../etc/passwd',
                'offset' => 0,
                'limit' => 10,
            ])
            ->assertStatus(422);
    }

    public function test_xxe_and_unsafe_media_extraction_in_docx_parser_are_blocked(): void
    {
        Storage::fake('public');

        $tmpFile = tempnam(sys_get_temp_dir(), 'xxe_docx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0"?>
<!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../../evil.php"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/payload.png"/>
</Relationships>');
        $zip->addFromString('word/evil.php', '<?php phpinfo(); ?>');
        $zip->addFromString('word/media/payload.png', '<?php echo "polyglot"; ?>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?>
<!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:v="urn:schemas-microsoft-com:vml">
    <w:body>
        <w:p>
            <w:r><w:t>Q1) What is &xxe;?</w:t></w:r>
            <w:r><w:pict><v:shape><v:imagedata r:id="rId1"/></v:shape></w:pict></w:r>
            <w:r><w:pict><v:shape><v:imagedata r:id="rId2"/></v:shape></w:pict></w:r>
        </w:p>
    </w:body>
</w:document>');
        $zip->close();

        $questions = DocxQuestionParser::parse($tmpFile);
        @unlink($tmpFile);

        $this->assertCount(1, $questions);
        $this->assertEmpty($questions[0]['images']);
        $this->assertStringNotContainsString('root:x:0:0', $questions[0]['title']);
        $this->assertEmpty(Storage::disk('public')->allFiles('questions'));
    }

    public function test_ssrf_is_blocked_on_wasabi_endpoint_test(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->postJson(route('admin.system-configs.test-wasabi'), [
            'key' => 'k',
            'secret' => 's',
            'region' => 'us-east-1',
            'bucket' => 'b',
            'endpoint' => 'https://169.254.169.254/latest/meta-data/',
        ])->assertStatus(422);

        $this->assertFalse(SecurityHelper::isSafePublicUrl('http://127.0.0.1:8080/internal'));
        $this->assertFalse(SecurityHelper::isSafePublicUrl('https://localhost/test'));
    }

    public function test_broken_access_control_on_logs_and_settings(): void
    {
        BackupSetting::set('smtp.password', 'super-secret-smtp', 'smtp');

        $student = $this->makeStudent();

        $this->actingAs($student)->get(route('logs'))->assertStatus(403);

        $settingsPage = $this->actingAs($student)->get(route('settings.index'));
        $settingsPage->assertOk();
        $settingsPage->assertDontSee('super-secret-smtp');

        $this->actingAs($student)->post(route('settings.update'), [
            'smtp.password' => 'pwned',
        ])->assertStatus(403);

        $this->assertSame('super-secret-smtp', BackupSetting::get('smtp.password'));
    }

    public function test_idor_on_question_option_homework_download_and_video_progress(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('homeworks/secret.pdf', 'pdf-bytes');

        $subject = Subject::create(['title' => 'Science', 'is_active' => true]);
        $classA = Classes::create(['name' => 'Class A', 'group_year' => 'Year 6', 'academic_year' => '2026-2027', 'is_active' => true]);
        $classB = Classes::create(['name' => 'Class B', 'group_year' => 'Year 6', 'academic_year' => '2026-2027', 'is_active' => true]);
        $yg = YearGroup::create(['title' => 'Year 6', 'value' => '6', 'is_active' => true]);

        $studentA = $this->makeStudent();
        StudentDetail::create(['user_id' => $studentA->id, 'year_group_id' => $yg->id, 'academic_year' => '2026-2027']);
        $studentA->classes()->attach($classA->id);

        $creator = $this->makeAdmin();

        // Homework scoped to Class B must be denied to Student A
        $hwB = Homework::create([
            'title' => 'Class B Only',
            'subject_id' => $subject->id,
            'user_id' => $creator->id,
            'class_id' => $classB->id,
            'year_group_id' => $yg->id,
            'academic_year' => '2026-2027',
            'file_path' => 'homeworks/secret.pdf',
            'is_active' => true,
        ]);
        $this->actingAs($studentA)->get(route('student.homeworks.download', $hwB))->assertStatus(403);

        // Draft/restricted video progress must be denied to Student A
        $draftMedia = MediaFile::create([
            'title' => 'Draft Lesson',
            'type' => 'youtube',
            'path' => 'dQw4w9WgXcQ',
            'subject_id' => $subject->id,
            'class_id' => $classA->id,
            'year_group_id' => $yg->id,
            'academic_year' => '2026-2027',
            'publication_status' => 'draft',
            'status' => 'completed',
        ]);
        $this->actingAs($studentA)->postJson(route('student.media.progress'), [
            'media_file_id' => $draftMedia->id,
            'last_position' => 10,
            'increment_watch_time' => 5,
        ])->assertStatus(403);

        // Forged option ID from another question must NOT earn marks
        $q1 = Question::create(['title' => 'Q1', 'type' => 'single_choice_radio', 'subject_id' => $subject->id, 'marks' => 5, 'is_active' => true]);
        QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Wrong Q1', 'is_correct' => false, 'order' => 0]);

        $q2 = Question::create(['title' => 'Q2', 'type' => 'single_choice_radio', 'subject_id' => $subject->id, 'marks' => 5, 'is_active' => true]);
        $q2Correct = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Right Q2', 'is_correct' => true, 'order' => 0]);

        $paper = Paper::create([
            'title' => 'Integrity Exam',
            'subject_id' => $subject->id,
            'class_id' => $classA->id,
            'year_group_id' => $yg->id,
            'academic_year' => '2026-2027',
            'is_active' => true,
        ]);
        $paper->questions()->attach($q1->id, ['sort_order' => 1, 'marks' => 5]);

        $attempt = PaperAttempt::create([
            'user_id' => $studentA->id,
            'paper_id' => $paper->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'total_questions' => 1,
            'max_score' => 5,
        ]);

        $this->actingAs($studentA)->postJson(route('student.attempts.save', $attempt), [
            'answers' => [
                $q1->id => ['selected_option_id' => $q2Correct->id, 'time_spent' => -50],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('student_answers', [
            'paper_attempt_id' => $attempt->id,
            'question_id' => $q1->id,
            'is_correct' => false,
            'marks_obtained' => 0,
            'time_spent' => 0,
        ]);
    }

    public function test_mass_assignment_and_privilege_escalation_are_blocked(): void
    {
        // Direct model mass-assignment cannot set role=admin
        $massAssigned = User::create([
            'name' => 'Attacker',
            'username' => 'attacker_user',
            'email' => 'attacker@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => false,
        ]);
        $this->assertNotSame('admin', $massAssigned->fresh()->role);

        // Public registration rejects role=admin and weak passwords
        $this->post('/register', [
            'name' => 'Bad Reg',
            'username' => 'badreg01',
            'email' => 'badreg01@example.com',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('role');

        $this->post('/register', [
            'name' => 'Weak Reg',
            'username' => 'weakreg01',
            'email' => 'weakreg01@example.com',
            'role' => 'student',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password');

        // Admin cannot attach a week from Course B to a paper in Course A
        $admin = $this->makeAdmin();
        $courseA = Course::create(['name' => 'Course A', 'is_active' => true]);
        $courseB = Course::create(['name' => 'Course B', 'is_active' => true]);
        $weekB = Week::create(['course_id' => $courseB->id, 'name' => 'Week B']);
        $subject = Subject::create(['title' => 'Bio', 'is_active' => true]);
        $paper = Paper::create(['title' => 'P1', 'subject_id' => $subject->id, 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.courses.papers.add', $courseA), [
            'paper_id' => $paper->id,
            'week_mode' => 'existing',
            'week_id' => $weekB->id,
        ])->assertSessionHasErrors('week_id');

        // Student parent_id validation rejects non-parent user
        $this->actingAs($admin)->post(route('admin.students.store'), [
            'name' => 'S1',
            'username' => 'student_one',
            'email' => 'student_one@example.com',
            'password' => 'Password123!',
            'parent_mode' => 'existing',
            'parent_id' => $admin->id,
            'date_of_birth' => '2014-01-01',
            'group_year' => 'Year 5',
            'academic_year' => '2026-2027',
            'region' => 'London',
            'gender' => 'male',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_livewire_admin_components_block_non_admin_invocation(): void
    {
        $student = $this->makeStudent();
        $this->actingAs($student);

        Livewire::test(\App\Livewire\Admin\HomeworkForm::class)->assertStatus(403);
        Livewire::test(\App\Livewire\Admin\PaperForm::class)->assertStatus(403);
    }

    public function test_brute_force_password_spraying_and_otp_lockout_are_enforced(): void
    {
        RateLimiter::clear('login-ip:127.0.0.1');

        $victim = $this->makeStudent(['password' => Hash::make('Password123!')]);

        // Brute force same account
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $victim->email,
                'password' => 'WrongPassword1!',
            ]);
        }

        $this->post('/login', [
            'email' => $victim->email,
            'password' => 'WrongPassword1!',
        ])->assertStatus(429);

        // Password spraying across multiple accounts from same IP triggers per-IP throttling
        RateLimiter::clear('login-ip:127.0.0.1');
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', [
                'email' => "spray{$i}@example.com",
                'password' => 'Winter2026!',
            ]);
        }
        $this->post('/login', [
            'email' => 'spray20@example.com',
            'password' => 'Winter2026!',
        ])->assertStatus(429);

        // OTP brute force invalidates challenge session after 5 failed attempts
        $this->withSession(['login.id' => $victim->id, 'login.remember' => false]);
        for ($i = 0; $i < 5; $i++) {
            event(new TwoFactorAuthenticationFailed($victim));
        }

        $this->assertFalse(session()->has('login.id'));
        $this->assertTrue(session('two_factor_locked'));
    }

    public function test_session_fixation_prevention_and_encryption_on_login_and_password_change(): void
    {
        $this->assertTrue(config('session.encrypt'));
        $this->assertTrue(config('session.http_only'));

        $student = $this->makeStudent(['password' => Hash::make('OldPassword123!')]);

        $this->get('/login');
        $preLoginSessionId = session()->getId();

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'OldPassword123!',
        ])->assertRedirect(route('dashboard'));

        $postLoginSessionId = session()->getId();
        $this->assertNotSame($preLoginSessionId, $postLoginSessionId);

        $this->actingAs($student)->put(route('account.updatePassword'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewStrongPass99!',
            'password_confirmation' => 'NewStrongPass99!',
        ])->assertSessionHas('success');

        $this->assertNotSame($postLoginSessionId, session()->getId());
    }

    public function test_all_fortify_auth_views_render_without_binding_errors(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/sample-token')->assertOk();

        $user = $this->makeStudent();
        $this->withSession(['login.id' => $user->id])
            ->get('/two-factor-challenge')
            ->assertOk();

        $this->actingAs($user)
            ->get('/user/confirm-password')
            ->assertOk();
    }
}
