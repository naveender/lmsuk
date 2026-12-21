<?php

use App\Mail\GroupReportMail;
use App\Mail\StudentReportMail;
use App\Models\Classes;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\StudentAnswer;
use App\Models\StudentDetail;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function buildSampleReportScenario(): array
{
    $parent = User::factory()->create([
        'role'     => 'parent',
        'name'     => 'Jordan Mercer',
        'username' => 'jordan_parent',
        'email'    => 'parent.mercer@example.com',
    ]);

    $student1 = User::factory()->create([
        'role'     => 'student',
        'name'     => 'Alex Mercer',
        'username' => 'alex_mercer',
        'email'    => 'alex@example.com',
    ]);
    StudentDetail::create([
        'user_id'       => $student1->id,
        'parent_id'     => $parent->id,
        'group_year'    => 'Grade 9A',
        'academic_year' => '2026-2027',
    ]);

    $student2 = User::factory()->create([
        'role'     => 'student',
        'name'     => 'Samira Khan',
        'username' => 'samira_khan',
        'email'    => 'samira@example.com',
    ]);
    StudentDetail::create([
        'user_id'       => $student2->id,
        'group_year'    => 'Grade 9A',
        'academic_year' => '2026-2027',
    ]);

    $class = Classes::create([
        'name'          => 'Grade 9A',
        'group_year'    => 'Grade 9A',
        'academic_year' => '2026-2027',
        'is_active'     => true,
    ]);
    $class->students()->attach([$student1->id, $student2->id]);

    $english = Subject::create(['title' => 'English', 'is_active' => true]);
    $maths = Subject::create(['title' => 'Maths', 'is_active' => true]);
    $vocabTopic = Topic::create(['name' => 'Vocabulary & Synonyms', 'subject_id' => $english->id, 'slug' => 'vocab-syn']);
    $numbersTopic = Topic::create(['name' => 'Numbers & Sequences', 'subject_id' => $maths->id, 'slug' => 'numbers-seq']);

    $paper = Paper::create([
        'title'         => 'Mid-Term Assessment',
        'type'          => 'exam',
        'subject_id'    => $english->id,
        'class_id'      => $class->id,
        'total_time'    => 60,
        'default_marks' => 1,
    ]);

    // Q1: Single Choice (1 mark) -> Correct
    $q1 = Question::create([
        'title'      => 'Identify the synonym of diligent.',
        'type'       => 'single_choice_radio',
        'subject_id' => $english->id,
        'topic_id'   => $vocabTopic->id,
        'difficulty' => 'easy',
        'marks'      => 1,
        'is_active'  => true,
    ]);
    $q1Opt1 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Hardworking', 'is_correct' => true, 'sort_order' => 0]);
    $q1Opt2 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Lazy', 'is_correct' => false, 'sort_order' => 1]);

    // Q2: Multiple Choice (2 marks) -> Partial / missed one
    $q2 = Question::create([
        'title'      => 'Select all prime numbers from the list',
        'type'       => 'multiple_choice',
        'subject_id' => $maths->id,
        'topic_id'   => $numbersTopic->id,
        'difficulty' => 'medium',
        'marks'      => 2,
        'is_active'  => true,
    ]);
    $q2Opt1 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => '2', 'is_correct' => true, 'sort_order' => 0]);
    $q2Opt2 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => '7', 'is_correct' => true, 'sort_order' => 1]);
    $q2Opt3 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => '11', 'is_correct' => true, 'sort_order' => 2]);
    $q2Opt4 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => '9', 'is_correct' => false, 'sort_order' => 3]);

    // Q3: Fill in the Blanks (2 marks) -> Correct
    $q3 = Question::create([
        'title'      => 'The past tense of go is ___ and past participle is ___',
        'type'       => 'fill_in_the_blanks',
        'subject_id' => $english->id,
        'topic_id'   => $vocabTopic->id,
        'difficulty' => 'medium',
        'marks'      => 2,
        'metadata'   => ['blank_answers' => ['went', 'gone']],
        'is_active'  => true,
    ]);

    // Q4: Matching Text (2 marks) -> Incorrect
    $q4 = Question::create([
        'title'      => 'Match the words with their antonyms',
        'type'       => 'matching_text',
        'subject_id' => $english->id,
        'topic_id'   => $vocabTopic->id,
        'difficulty' => 'easy',
        'marks'      => 2,
        'metadata'   => [
            'matching_pairs' => [
                ['left' => 'Hot', 'right' => 'Cold'],
                ['left' => 'High', 'right' => 'Low'],
            ],
        ],
        'is_active'  => true,
    ]);

    // Q5: Free Text (5 marks) -> Graded 4/5 with feedback
    $q5 = Question::create([
        'title'      => 'Write an essay about your favorite book',
        'type'       => 'free_text',
        'subject_id' => $english->id,
        'topic_id'   => $vocabTopic->id,
        'difficulty' => 'hard',
        'marks'      => 5,
        'is_active'  => true,
    ]);

    $paper->questions()->attach([
        $q1->id => ['sort_order' => 1, 'marks' => 1],
        $q2->id => ['sort_order' => 2, 'marks' => 2],
        $q3->id => ['sort_order' => 3, 'marks' => 2],
        $q4->id => ['sort_order' => 4, 'marks' => 2],
        $q5->id => ['sort_order' => 5, 'marks' => 5],
    ]);

    // Student 1 attempt (8.5 / 12 = 70.8%, Rank #2 of 2 in Class)
    $attempt1 = PaperAttempt::create([
        'user_id'         => $student1->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 2538, // 42m 18s
        'score'           => 8.5,
        'max_score'       => 12,
        'correct_answers' => 3,
        'total_questions' => 5,
        'started_at'      => now()->subMinutes(50),
        'completed_at'    => now()->subMinutes(8),
    ]);

    StudentAnswer::create([
        'paper_attempt_id'   => $attempt1->id,
        'question_id'        => $q1->id,
        'selected_option_id' => $q1Opt1->id,
        'is_correct'         => true,
        'marks_obtained'     => 1,
    ]);

    StudentAnswer::create([
        'paper_attempt_id' => $attempt1->id,
        'question_id'      => $q2->id,
        'selected_options' => [$q2Opt1->id, $q2Opt2->id],
        'is_correct'       => false,
        'marks_obtained'   => 1.5,
    ]);

    StudentAnswer::create([
        'paper_attempt_id' => $attempt1->id,
        'question_id'      => $q3->id,
        'answer_text'      => json_encode(['went', 'gone']),
        'is_correct'       => true,
        'marks_obtained'   => 2,
    ]);

    StudentAnswer::create([
        'paper_attempt_id' => $attempt1->id,
        'question_id'      => $q4->id,
        'answer_text'      => json_encode(['Low', 'Cold']),
        'is_correct'       => false,
        'marks_obtained'   => 0,
    ]);

    StudentAnswer::create([
        'paper_attempt_id' => $attempt1->id,
        'question_id'      => $q5->id,
        'answer_text'      => 'This is my thoughtful book review discussing character arcs and themes.',
        'is_correct'       => false,
        'marks_obtained'   => 4,
        'feedback'         => 'Well structured essay!',
        'graded_at'        => now(),
    ]);

    // Student 2 higher score attempt (11 / 12, Rank #1 of 2 in Class)
    PaperAttempt::create([
        'user_id'         => $student2->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 1800,
        'score'           => 11,
        'max_score'       => 12,
        'correct_answers' => 4,
        'total_questions' => 5,
        'started_at'      => now()->subMinutes(40),
        'completed_at'    => now()->subMinutes(10),
    ]);

    return compact('student1', 'student2', 'parent', 'class', 'paper', 'attempt1', 'q1', 'q1Opt2', 'q2', 'q5');
}

test('non-admin users cannot access create report endpoints', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'rep_student']);

    $this->get(route('admin.reports.index'))->assertRedirect();
    $this->actingAs($student)->get(route('admin.reports.index'))->assertStatus(403);
    $this->actingAs($student)->getJson(route('admin.reports.data'))->assertStatus(403);
    $this->actingAs($student)->postJson(route('admin.reports.regrade'), ['attempt_id' => 1])->assertStatus(403);
    $this->actingAs($student)->postJson(route('admin.reports.email-parents'), ['attempt_id' => 1, 'email' => 'x@example.com'])->assertStatus(403);
    $this->actingAs($student)->getJson(route('admin.reports.group.data'))->assertStatus(403);
    $this->actingAs($student)->get(route('admin.reports.group.export-pdf', ['paper_id' => 1]))->assertStatus(403);
    $this->actingAs($student)->get(route('admin.reports.group.export-csv', ['paper_id' => 1]))->assertStatus(403);
    $this->actingAs($student)->postJson(route('admin.reports.group.email-summary'), ['paper_id' => 1, 'email' => 'x@example.com'])->assertStatus(403);
});

test('admin can view create report page and fetch real-time individual student report data', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'rep_admin']);
    $data = buildSampleReportScenario();

    $pageResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
        'student_id' => $data['student1']->id,
        'attempt_id' => $data['attempt1']->id,
    ]));

    $pageResponse->assertStatus(200);
    $pageResponse->assertSee('Individual Student Report');
    $pageResponse->assertSee('Alex Mercer');

    $jsonResponse = $this->actingAs($admin)->getJson(route('admin.reports.data', [
        'class_id'   => $data['class']->id,
        'student_id' => $data['student1']->id,
        'attempt_id' => $data['attempt1']->id,
    ]));

    $jsonResponse->assertStatus(200);
    $payload = $jsonResponse->json();

    expect($payload['success'])->toBeTrue();
    expect($payload['report']['student']['name'])->toBe('Alex Mercer');
    expect($payload['report']['student']['parent_email'])->toBe('parent.mercer@example.com');
    expect($payload['report']['attempt']['time_short'])->toBe('42m 18s');
    expect($payload['report']['kpis']['score_earned'])->toBe('8.5');
    expect($payload['report']['kpis']['score_max'])->toBe('12');
    expect($payload['report']['kpis']['passed'])->toBeTrue();
    expect($payload['report']['kpis']['rank'])->toBe(2);
    expect($payload['report']['kpis']['cohort_total'])->toBe(2);
    expect($payload['report']['kpis']['rank_subtext'])->toBe('Rank #2 of 2 in Class');

    // Subject & Topic + Question Type breakdown
    expect($payload['report']['subject_topic_breakdown'])->toHaveCount(2);
    expect($payload['report']['question_type_breakdown'])->toHaveCount(5);

    // Question rows verification
    $rows = collect($payload['report']['questions']);
    expect($rows)->toHaveCount(5);
    expect($rows[0]['status_key'])->toBe('correct');
    expect($rows[1]['status_key'])->toBe('partial');
    expect($rows[1]['student_answer'])->toContain('missed 11');
    expect($rows[2]['student_answer'])->toBe('went | gone');
    expect($rows[3]['student_answer'])->toBe('0/2 correct pairs');
    expect($rows[4]['status_key'])->toBe('graded');
    expect($rows[4]['feedback'])->toBe('Well structured essay!');
});

test('admin can regrade objective answers and manually grade with feedback in real time', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'rep_admin_grade']);
    $data = buildSampleReportScenario();
    $attempt = $data['attempt1'];

    // Change Q1 answer key so student1's selected option becomes incorrect, then regrade
    QuestionOption::where('question_id', $data['q1']->id)->update(['is_correct' => false]);
    $data['q1Opt2']->update(['is_correct' => true]);

    $regradeRes = $this->actingAs($admin)->postJson(route('admin.reports.regrade'), [
        'attempt_id' => $attempt->id,
    ]);

    $regradeRes->assertStatus(200);
    $regradedReport = $regradeRes->json('report');
    expect($regradedReport['questions'][0]['status_key'])->toBe('incorrect');
    // Free text manual grade (4/5) should remain preserved
    expect($regradedReport['questions'][4]['marks_earned'])->toBe(4);

    // Now manually update Q5 (Free Text) to 5/5 with updated feedback
    $gradeRes = $this->actingAs($admin)->postJson(route('admin.reports.grade-question', $attempt), [
        'question_id'    => $data['q5']->id,
        'marks_obtained' => 5,
        'is_correct'     => true,
        'feedback'       => 'Outstanding analysis after revision.',
    ]);

    $gradeRes->assertStatus(200);
    $gradedReport = $gradeRes->json('report');
    expect($gradedReport['questions'][4]['marks_display'])->toBe('5/5');
    expect($gradedReport['questions'][4]['feedback'])->toBe('Outstanding analysis after revision.');

    // Reject grading a question that is not part of the paper
    $unrelatedQ = Question::create(['title' => 'Unrelated', 'type' => 'free_text', 'marks' => 1, 'is_active' => true]);
    $this->actingAs($admin)->postJson(route('admin.reports.grade-question', $attempt), [
        'question_id'    => $unrelatedQ->id,
        'marks_obtained' => 1,
    ])->assertStatus(422);
});

test('admin can export valid pdf and email report to parents', function () {
    Mail::fake();
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'rep_admin_pdf']);
    $data = buildSampleReportScenario();
    $attempt = $data['attempt1'];

    $pdfRes = $this->actingAs($admin)->get(route('admin.reports.export-pdf', [
        'attempt_id' => $attempt->id,
    ]));

    $pdfRes->assertStatus(200);
    $pdfRes->assertHeader('Content-Type', 'application/pdf');
    $pdfBytes = $pdfRes->getContent();
    expect($pdfBytes)->toStartWith('%PDF-1.4');
    expect($pdfBytes)->toContain('Individual Student Report');
    expect($pdfBytes)->toContain('%%EOF');

    $mailRes = $this->actingAs($admin)->postJson(route('admin.reports.email-parents'), [
        'attempt_id'  => $attempt->id,
        'email'       => 'parent.mercer@example.com',
        'custom_note' => 'Great progress on vocabulary!',
    ]);

    $mailRes->assertStatus(200);
    Mail::assertSent(StudentReportMail::class, function (StudentReportMail $mail) {
        return $mail->hasTo('parent.mercer@example.com')
            && $mail->customNote === 'Great progress on vocabulary!'
            && count($mail->attachments()) === 1;
    });
});

test('admin can view group report mode and fetch live group kpis, distribution, and leaderboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'rep_admin_group']);
    $data = buildSampleReportScenario();

    $pageResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
        'mode'     => 'group',
        'class_id' => $data['class']->id,
        'paper_id' => $data['paper']->id,
    ]));

    $pageResponse->assertStatus(200);
    $pageResponse->assertSee('Individual Report');
    $pageResponse->assertSee('Group Report');
    $pageResponse->assertSee('Score Distribution');
    $pageResponse->assertSee('Subject Average Performance');
    $pageResponse->assertSee('Student Leaderboard');

    $jsonRes = $this->actingAs($admin)->getJson(route('admin.reports.group.data', [
        'class_id' => $data['class']->id,
        'paper_id' => $data['paper']->id,
    ]));

    $jsonRes->assertStatus(200);
    $payload = $jsonRes->json();

    expect($payload['success'])->toBeTrue();
    expect($payload['report']['group']['name'])->toBe('Grade 9A');
    expect($payload['report']['group']['student_count'])->toBe(2);
    expect($payload['report']['kpis']['has_completed'])->toBeTrue();
    expect($payload['report']['kpis']['avg_score'])->toBe('9.8');
    expect($payload['report']['kpis']['max_score'])->toBe('12');
    expect($payload['report']['kpis']['pass_rate'])->toBe(100);
    expect($payload['report']['kpis']['highest_score'])->toBe('11');
    expect($payload['report']['kpis']['lowest_score'])->toBe('8.5');
    expect($payload['report']['kpis']['top_student_subtext'])->toBe('Top Score: Samira Khan (11/12)');
    expect($payload['report']['score_distribution'])->toHaveCount(5);
    expect(collect($payload['report']['score_distribution'])->sum('count'))->toBe(2);
    expect($payload['report']['leaderboard'])->toHaveCount(2);
    expect($payload['report']['leaderboard'][0]['student_name'])->toBe('Samira Khan');
    expect($payload['report']['leaderboard'][0]['rank_display'])->toBe('#1');
    expect($payload['report']['leaderboard'][1]['student_name'])->toBe('Alex Mercer');
    expect($payload['report']['leaderboard'][1]['rank_display'])->toBe('#2');
});

test('admin can export group report pdf, csv, and email summary', function () {
    Mail::fake();
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'rep_admin_group_export']);
    $data = buildSampleReportScenario();

    $pdfRes = $this->actingAs($admin)->get(route('admin.reports.group.export-pdf', [
        'class_id' => $data['class']->id,
        'paper_id' => $data['paper']->id,
    ]));

    $pdfRes->assertStatus(200);
    $pdfRes->assertHeader('Content-Type', 'application/pdf');
    $pdfBytes = $pdfRes->getContent();
    expect($pdfBytes)->toStartWith('%PDF-1.4');
    expect($pdfBytes)->toContain('Group Assessment Report');
    expect($pdfBytes)->toContain('%%EOF');

    $csvRes = $this->actingAs($admin)->get(route('admin.reports.group.export-csv', [
        'class_id' => $data['class']->id,
        'paper_id' => $data['paper']->id,
    ]));

    $csvRes->assertStatus(200);
    expect($csvRes->headers->get('Content-Type'))->toContain('text/csv');
    $csvContent = $csvRes->getContent();
    expect($csvContent)->toContain('Samira Khan');
    expect($csvContent)->toContain('Alex Mercer');

    $mailRes = $this->actingAs($admin)->postJson(route('admin.reports.group.email-summary'), [
        'class_id'    => (string) $data['class']->id,
        'paper_id'    => $data['paper']->id,
        'email'       => 'principal@example.com, coordinator@example.com',
        'custom_note' => 'Cohort summary attached.',
    ]);

    $mailRes->assertStatus(200);
    Mail::assertSent(GroupReportMail::class, function (GroupReportMail $mail) {
        return $mail->hasTo('principal@example.com')
            && $mail->hasTo('coordinator@example.com')
            && $mail->customNote === 'Cohort summary attached.'
            && count($mail->attachments()) === 1;
    });
});
