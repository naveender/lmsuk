<?php

use App\Models\User;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('guest or student cannot access import page', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'student_test']);

    // Guest redirect to login
    $this->get(route('admin.questions.import-form'))->assertRedirect();

    // Student forbidden / redirect (depending on how middleware acts)
    // The role:admin middleware aborts 403 or redirects. Let's verify actingAs returns 403.
    $this->actingAs($student)
        ->get(route('admin.questions.import-form'))
        ->assertStatus(403);
});

test('admin can access import page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);

    $response = $this->actingAs($admin)
        ->get(route('admin.questions.import-form'));

    $response->assertStatus(200);
    $response->assertSee('Import Questions');
});

test('admin can download sample CSV', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);

    $response = $this->actingAs($admin)
        ->get(route('admin.questions.import-sample'));

    $response->assertStatus(200);
    $response->assertHeader('Content-Disposition', 'attachment; filename=questions_import_sample.csv');
    
    $content = $response->streamedContent();
    expect($content)->toContain('title,description,type,subject');
    expect($content)->toContain('Identify the synonym of the word \'diligent\'.');
});

test('admin can parse valid CSV file', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);

    // Create a dummy CSV file content
    $csvContent = "title,description,type,subject,topic,subtopic,difficulty,marks,explanation,option_1,option_2,option_3,option_4,option_5,correct_options\n";
    $csvContent .= "Test Question 1,Desc,single_choice_radio,Math,Calculus,,easy,1,explain,optA,optB,,,2\n";
    
    $file = UploadedFile::fake()->createWithContent('questions.csv', $csvContent);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-parse'), [
            'file' => $file
        ]);

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'success',
        'import_token',
        'total_rows',
        'headers'
    ]);
    
    $data = $response->json();
    expect($data['success'])->toBeTrue();
    expect($data['total_rows'])->toBe(1);
    
    // Clean up temporary file
    $tempPath = storage_path('app/temp_imports/import_' . $data['import_token'] . '.csv');
    if (file_exists($tempPath)) {
        unlink($tempPath);
    }
});

test('admin can process import chunks and auto create relations', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);

    // 1. Prepare CSV Content
    $headers = [
        'title', 'description', 'type', 'subject', 'topic', 'subtopic', 'difficulty', 'marks', 'explanation',
        'option_1', 'option_2', 'option_3', 'option_4', 'option_5', 'correct_options',
        'blank_answers', 'match_left_1', 'match_right_1', 'match_left_2', 'match_right_2',
        'match_left_3', 'match_right_3', 'match_left_4', 'match_right_4',
        'word_limit', 'allowed_file_types', 'max_file_size'
    ];

    $rows = [
        [
            'title' => 'Calculus Limit Question',
            'description' => 'What is limit?',
            'type' => 'single_choice_radio',
            'subject' => 'Math',
            'topic' => 'Calculus',
            'subtopic' => 'Limits',
            'difficulty' => 'easy',
            'marks' => 2,
            'explanation' => 'Simple explanation',
            'option_1' => 'Option A',
            'option_2' => 'Option B',
            'option_3' => 'Option C',
            'option_4' => 'Option D',
            'correct_options' => '1',
        ],
        [
            'title' => 'The formula of water is [blank] and carbon dioxide is [blank]',
            'type' => 'fill_in_the_blanks',
            'subject' => 'Math',
            'topic' => 'Calculus',
            'subtopic' => 'Limits',
            'difficulty' => 'medium',
            'marks' => 1,
            'blank_answers' => 'H2O|CO2',
        ],
        [
            'title' => 'Matching Elements',
            'type' => 'matching_text',
            'subject' => 'Chemistry',
            'topic' => 'Periodic',
            'subtopic' => 'Bonds',
            'difficulty' => 'hard',
            'marks' => 5,
            'match_left_1' => 'Left A',
            'match_right_1' => 'Right A',
            'match_left_2' => 'Left B',
            'match_right_2' => 'Right B',
        ],
        [
            'title' => 'Essay Question',
            'type' => 'free_text',
            'subject' => 'English',
            'topic' => 'Grammar',
            'difficulty' => 'easy',
            'marks' => 1,
            'word_limit' => 500,
        ],
    ];

    $handle = fopen('php://temp', 'r+');
    fputcsv($handle, $headers);
    foreach ($rows as $row) {
        $data = [];
        foreach ($headers as $header) {
            $data[] = $row[$header] ?? '';
        }
        fputcsv($handle, $data);
    }
    rewind($handle);
    $csvContent = stream_get_contents($handle);
    fclose($handle);

    $token = \Illuminate\Support\Str::random(32);
    $tempDir = storage_path('app/temp_imports');
    if (!file_exists($tempDir)) {
        mkdir($tempDir, 0755, true);
    }
    file_put_contents($tempDir . '/import_' . $token . '.csv', $csvContent);

    // 2. Process first chunk (offset 0, limit 2)
    $response = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-process'), [
            'import_token' => $token,
            'offset' => 0,
            'limit' => 2
        ]);

    $response->assertStatus(200);
    $data = $response->json();
    
    expect($data['success'])->toBeTrue();
    expect($data['results']['success_count'])->toBe(2);
    expect($data['results']['failed_count'])->toBe(0);
    expect($data['results']['completed'])->toBeFalse();

    // Verify database changes
    $subject = Subject::where('title', 'Math')->first();
    expect($subject)->not->toBeNull();
    
    $topic = Topic::where('name', 'Calculus')->where('subject_id', $subject->id)->first();
    expect($topic)->not->toBeNull();

    $subtopic = Topic::where('name', 'Limits')->where('parent', $topic->id)->first();
    expect($subtopic)->not->toBeNull();

    $q1 = Question::where('title', 'Calculus Limit Question')->first();
    expect($q1)->not->toBeNull();
    expect($q1->type)->toBe('single_choice_radio');
    expect($q1->difficulty)->toBe('easy');
    expect($q1->marks)->toBe(2);
    expect($q1->options)->toHaveCount(4);
    expect($q1->options[0]->option_text)->toBe('Option A');
    expect($q1->options[0]->is_correct)->toBeTrue();
    expect($q1->options[1]->is_correct)->toBeFalse();

    $q2 = Question::where('title', 'The formula of water is ___ and carbon dioxide is ___')->first();
    expect($q2)->not->toBeNull();
    expect($q2->type)->toBe('fill_in_the_blanks');
    expect($q2->description)->toBe('The formula of water is ___ and carbon dioxide is ___');
    expect($q2->metadata['blank_answers'])->toBe(['H2O', 'CO2']);

    // 3. Process second chunk (offset 2, limit 2)
    $response2 = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-process'), [
            'import_token' => $token,
            'offset' => 2,
            'limit' => 2
        ]);

    $response2->assertStatus(200);
    $data2 = $response2->json();

    expect($data2['success'])->toBeTrue();
    expect($data2['results']['success_count'])->toBe(2);
    expect($data2['results']['completed'])->toBeTrue(); // All 4 rows processed

    // Verify second chunk
    $q3 = Question::where('title', 'Matching Elements')->first();
    expect($q3)->not->toBeNull();
    expect($q3->metadata['matching_pairs'])->toHaveCount(2);
    expect($q3->metadata['matching_pairs'][0])->toBe(['left' => 'Left A', 'right' => 'Right A']);

    $q4 = Question::where('title', 'Essay Question')->first();
    expect($q4)->not->toBeNull();
    expect($q4->metadata['word_limit'])->toBe(500);

    // Verify temp file has been automatically deleted
    expect(file_exists($tempDir . '/import_' . $token . '.csv'))->toBeFalse();
});

test('import parse returns preview questions with UTF-8 BOM and staging persists edited questions and options', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_preview_stage']);
    $subject = Subject::create(['title' => 'English', 'is_active' => true]);

    // CSV with UTF-8 BOM, a typo in question 1, and an unwanted question 2
    $csvContent = "\xEF\xBB\xBFtitle,description,type,subject,topic,subtopic,difficulty,marks,explanation,option_1,option_2,option_3,correct_options\n";
    $csvContent .= "\"What is 2+2 typo?\",\"Pick one\",single_choice_radio,\"English\",\"Arithmetic\",\"\",easy,1,\"Old exp\",\"Three\",\"Four\",\"Five\",1\n";
    $csvContent .= "\"Duplicate row to exclude\",\"\",single_choice_radio,\"English\",\"Arithmetic\",\"\",easy,1,\"\",\"A\",\"B\",,2\n";

    $file = UploadedFile::fake()->createWithContent('preview_test.csv', $csvContent);

    $parseResponse = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-parse'), [
            'file' => $file,
        ]);

    $parseResponse->assertStatus(200);
    $parsed = $parseResponse->json();
    expect($parsed['success'])->toBeTrue();
    expect($parsed['source_format'])->toBe('csv');
    expect($parsed['total_rows'])->toBe(2);
    expect($parsed['questions'])->toHaveCount(2);
    expect($parsed['questions'][0]['title'])->toBe('What is 2+2 typo?');
    expect($parsed['questions'][0]['options'])->toHaveCount(3);
    expect($parsed['questions'][0]['options'][0]['is_correct'])->toBeTrue();
    expect($parsed['questions'][0]['subject_id'])->toBe($subject->id);

    $token = $parsed['import_token'];

    // Edit question 1 before Start Import: fix title, edit options, change correct answer to index 1 ("4"), update marks & explanation; exclude question 2
    $editedQ1 = $parsed['questions'][0];
    $editedQ1['title'] = 'What is 2 + 2?';
    $editedQ1['marks'] = 3;
    $editedQ1['negative_marks'] = 0.5;
    $editedQ1['explanation'] = '2 + 2 equals 4.';
    $editedQ1['options'] = [
        ['option_text' => '3', 'is_correct' => false, 'option_image' => null, 'letter' => 'A'],
        ['option_text' => '4', 'is_correct' => true, 'option_image' => null, 'letter' => 'B'],
        ['option_text' => '5', 'is_correct' => false, 'option_image' => null, 'letter' => 'C'],
        ['option_text' => '6', 'is_correct' => false, 'option_image' => null, 'letter' => 'D'],
    ];

    $excludedQ2 = $parsed['questions'][1];
    $excludedQ2['included'] = false;

    $stageResponse = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-stage'), [
            'import_token' => $token,
            'subject_id' => $subject->id,
            'questions' => [$editedQ1, $excludedQ2],
        ]);

    $stageResponse->assertStatus(200);
    expect($stageResponse->json('total_rows'))->toBe(1);

    // Run chunked import on staged payload
    $processResponse = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-process'), [
            'import_token' => $token,
            'offset' => 0,
            'limit' => 10,
        ]);

    $processResponse->assertStatus(200);
    $results = $processResponse->json('results');
    expect($results['success_count'])->toBe(1);
    expect($results['failed_count'])->toBe(0);
    expect($results['completed'])->toBeTrue();

    // Verify edited question saved, excluded question NOT saved, temp files cleaned up
    expect(Question::where('title', 'What is 2+2 typo?')->exists())->toBeFalse();
    expect(Question::where('title', 'Duplicate row to exclude')->exists())->toBeFalse();

    $savedQ = Question::with('options')->where('title', 'What is 2 + 2?')->first();
    expect($savedQ)->not->toBeNull();
    expect($savedQ->marks)->toBe(3);
    expect($savedQ->metadata['negative_marks'])->toBe(0.5);
    expect($savedQ->explanation)->toBe('2 + 2 equals 4.');
    expect($savedQ->options)->toHaveCount(4);
    expect($savedQ->options[1]->option_text)->toBe('4');
    expect($savedQ->options[1]->is_correct)->toBeTrue();
    expect($savedQ->options[0]->is_correct)->toBeFalse();

    $tempDir = storage_path('app/temp_imports');
    expect(file_exists($tempDir . '/import_' . $token . '.json'))->toBeFalse();
    expect(file_exists($tempDir . '/import_' . $token . '.csv'))->toBeFalse();
    expect(file_exists($tempDir . '/import_' . $token . '_meta.json'))->toBeFalse();
});

test('import preview image upload and stage security checks work properly', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_img_sec']);
    $student = User::factory()->create(['role' => 'student', 'username' => 'student_img_sec']);

    $validImg = UploadedFile::fake()->image('diagram.png', 120, 80);

    // Non-admin blocked
    $this->actingAs($student)
        ->postJson(route('admin.questions.import-upload-image'), ['image' => $validImg])
        ->assertStatus(403);

    // Admin can upload valid image
    $uploadRes = $this->actingAs($admin)
        ->postJson(route('admin.questions.import-upload-image'), [
            'image' => $validImg,
            'target' => 'question',
        ]);

    $uploadRes->assertStatus(200);
    $uploadData = $uploadRes->json();
    expect($uploadData['success'])->toBeTrue();
    expect($uploadData['path'])->toStartWith('questions/');
    Storage::disk('public')->assertExists($uploadData['path']);

    // SVG upload rejected
    $svgImg = UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $this->actingAs($admin)
        ->postJson(route('admin.questions.import-upload-image'), ['image' => $svgImg])
        ->assertStatus(422);

    // Path traversal import_token rejected on stage
    $this->actingAs($admin)
        ->postJson(route('admin.questions.import-stage'), [
            'import_token' => '../../etc/passwd',
            'questions' => [['title' => 'Test', 'type' => 'free_text']],
        ])
        ->assertStatus(422);
});

test('import view renders preview workspace and staging endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_view_check']);

    $response = $this->actingAs($admin)->get(route('admin.questions.import-form'));
    $response->assertStatus(200);
    $response->assertSee('Pre-Import Question Preview');
    $response->assertSee(route('admin.questions.import-stage'), false);
    $response->assertSee(route('admin.questions.import-upload-image'), false);
});
