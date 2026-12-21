<?php

use App\Mail\CohortReportMail;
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
use App\Models\YearGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function buildCohortScenario(): array
{
    $tutor = User::factory()->create([
        'role'     => 'tutor',
        'name'     => 'Dr. Elena Vance',
        'username' => 'elena_tutor',
        'email'    => 'elena.tutor@example.com',
    ]);

    YearGroup::create([
        'title'       => 'Year 9',
        'value'       => 'Year 9',
        'description' => 'Year 9 Group',
        'is_active'   => true,
    ]);

    $cohortA = Classes::create([
        'name'          => 'Grade 9 - Cohort A',
        'group_year'    => 'Year 9',
        'academic_year' => '2026-2027',
        'is_active'     => true,
    ]);

    $cohortB = Classes::create([
        'name'          => 'Grade 9 - Cohort B',
        'group_year'    => 'Year 9',
        'academic_year' => '2026-2027',
        'is_active'     => true,
    ]);

    $s1 = User::factory()->create(['role' => 'student', 'name' => 'Priya Patel', 'username' => 'priya_p', 'email' => 'priya@example.com']);
    $s2 = User::factory()->create(['role' => 'student', 'name' => 'Aarav Mehta', 'username' => 'aarav_m', 'email' => 'aarav@example.com']);
    $s3 = User::factory()->create(['role' => 'student', 'name' => 'Noah Williams', 'username' => 'noah_w', 'email' => 'noah@example.com']);
    $s4 = User::factory()->create(['role' => 'student', 'name' => 'Chloe Brooks', 'username' => 'chloe_b', 'email' => 'chloe@example.com']);

    foreach ([$s1, $s2, $s3, $s4] as $stu) {
        StudentDetail::create([
            'user_id'       => $stu->id,
            'group_year'    => 'Year 9',
            'academic_year' => '2026-2027',
        ]);
    }

    // 4 students in Cohort A (3 completed + 1 not started => 75% completion)
    $cohortA->students()->attach([$s1->id, $s2->id, $s3->id, $s4->id]);

    $sb1 = User::factory()->create(['role' => 'student', 'name' => 'Liam Turner', 'username' => 'liam_t', 'email' => 'liam@example.com']);
    StudentDetail::create(['user_id' => $sb1->id, 'group_year' => 'Year 9', 'academic_year' => '2026-2027']);
    $cohortB->students()->attach([$sb1->id]);

    $english = Subject::create(['title' => 'English', 'is_active' => true]);
    $maths = Subject::create(['title' => 'Maths & Number Reasoning', 'is_active' => true]);
    $verbal = Subject::create(['title' => 'Verbal Reasoning', 'is_active' => true]);

    $vocabTopic = Topic::create(['name' => 'Vocabulary', 'subject_id' => $english->id, 'slug' => 'coh-vocab']);
    $pctTopic = Topic::create(['name' => 'Percentages', 'subject_id' => $maths->id, 'slug' => 'coh-pct']);
    $logicTopic = Topic::create(['name' => 'Analogies', 'subject_id' => $verbal->id, 'slug' => 'coh-analogies']);

    $paper = Paper::create([
        'title'         => 'Mid-Term Assessment',
        'type'          => 'exam',
        'subject_id'    => $english->id,
        'class_id'      => $cohortA->id,
        'total_time'    => 60,
        'default_marks' => 10,
    ]);

    // Q1 (English - Vocabulary, 10 marks) - High success (100%)
    $q1 = Question::create([
        'title'      => 'Synonym Identification',
        'type'       => 'single_choice_radio',
        'subject_id' => $english->id,
        'topic_id'   => $vocabTopic->id,
        'difficulty' => 'easy',
        'marks'      => 10,
        'is_active'  => true,
    ]);
    $q1Correct = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Diligent', 'is_correct' => true, 'sort_order' => 0]);

    // Q2 (Maths - Percentages, 10 marks) - Low success (33% -> critical review needed)
    $q2 = Question::create([
        'title'      => 'Percentage Change Calculation',
        'type'       => 'single_choice_radio',
        'subject_id' => $maths->id,
        'topic_id'   => $pctTopic->id,
        'difficulty' => 'hard',
        'marks'      => 10,
        'is_active'  => true,
    ]);
    $q2Correct = QuestionOption::create(['question_id' => $q2->id, 'option_text' => '25%', 'is_correct' => true, 'sort_order' => 0]);

    // Q3 (Verbal - Analogies, 10 marks) - Medium success (60% -> needs review)
    $q3 = Question::create([
        'title'      => 'Verbal Analogy Pattern',
        'type'       => 'single_choice_radio',
        'subject_id' => $verbal->id,
        'topic_id'   => $logicTopic->id,
        'difficulty' => 'medium',
        'marks'      => 10,
        'is_active'  => true,
    ]);
    $q3Correct = QuestionOption::create(['question_id' => $q3->id, 'option_text' => 'Book', 'is_correct' => true, 'sort_order' => 0]);

    $paper->questions()->attach([
        $q1->id => ['sort_order' => 1, 'marks' => 10],
        $q2->id => ['sort_order' => 2, 'marks' => 10],
        $q3->id => ['sort_order' => 3, 'marks' => 10],
    ]);

    // Priya Patel: 28 / 30 (93.3% - High Achiever)
    $a1 = PaperAttempt::create([
        'user_id'         => $s1->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 2290, // 38m 10s
        'score'           => 28,
        'max_score'       => 30,
        'correct_answers' => 2,
        'total_questions' => 3,
        'completed_at'    => now()->subMinutes(15),
    ]);
    StudentAnswer::create(['paper_attempt_id' => $a1->id, 'question_id' => $q1->id, 'selected_option_id' => $q1Correct->id, 'is_correct' => true, 'marks_obtained' => 10, 'time_spent' => 45]);
    StudentAnswer::create(['paper_attempt_id' => $a1->id, 'question_id' => $q2->id, 'selected_option_id' => $q2Correct->id, 'is_correct' => true, 'marks_obtained' => 10, 'time_spent' => 90]);
    StudentAnswer::create(['paper_attempt_id' => $a1->id, 'question_id' => $q3->id, 'selected_option_id' => $q3Correct->id, 'is_correct' => false, 'marks_obtained' => 8, 'time_spent' => 60]);

    // Aarav Mehta: 20 / 30 (66.7% - Developing / Passed)
    $a2 = PaperAttempt::create([
        'user_id'         => $s2->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 2466, // 41m 06s
        'score'           => 20,
        'max_score'       => 30,
        'correct_answers' => 2,
        'total_questions' => 3,
        'completed_at'    => now()->subMinutes(10),
    ]);
    StudentAnswer::create(['paper_attempt_id' => $a2->id, 'question_id' => $q1->id, 'selected_option_id' => $q1Correct->id, 'is_correct' => true, 'marks_obtained' => 10, 'time_spent' => 50]);
    StudentAnswer::create(['paper_attempt_id' => $a2->id, 'question_id' => $q2->id, 'selected_option_id' => null, 'is_correct' => false, 'marks_obtained' => 0, 'time_spent' => 120]);
    StudentAnswer::create(['paper_attempt_id' => $a2->id, 'question_id' => $q3->id, 'selected_option_id' => $q3Correct->id, 'is_correct' => true, 'marks_obtained' => 10, 'time_spent' => 55]);

    // Noah Williams: 10 / 30 (33.3% - Needs Review / Failed)
    $a3 = PaperAttempt::create([
        'user_id'         => $s3->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 2600,
        'score'           => 10,
        'max_score'       => 30,
        'correct_answers' => 1,
        'total_questions' => 3,
        'completed_at'    => now()->subMinutes(5),
    ]);
    StudentAnswer::create(['paper_attempt_id' => $a3->id, 'question_id' => $q1->id, 'selected_option_id' => $q1Correct->id, 'is_correct' => true, 'marks_obtained' => 10, 'time_spent' => 40]);
    StudentAnswer::create(['paper_attempt_id' => $a3->id, 'question_id' => $q2->id, 'selected_option_id' => null, 'is_correct' => false, 'marks_obtained' => 0, 'time_spent' => 80]);
    StudentAnswer::create(['paper_attempt_id' => $a3->id, 'question_id' => $q3->id, 'selected_option_id' => null, 'is_correct' => false, 'marks_obtained' => 0, 'time_spent' => 70]);

    // Chloe Brooks ($s4): Not Started (no PaperAttempt)

    // Cohort B student: 15 / 30 (50.0%)
    $ab1 = PaperAttempt::create([
        'user_id'         => $sb1->id,
        'paper_id'        => $paper->id,
        'status'          => 'completed',
        'time_spent'      => 1800,
        'score'           => 15,
        'max_score'       => 30,
        'correct_answers' => 1,
        'total_questions' => 3,
        'completed_at'    => now()->subMinutes(20),
    ]);
    StudentAnswer::create(['paper_attempt_id' => $ab1->id, 'question_id' => $q1->id, 'selected_option_id' => $q1Correct->id, 'is_correct' => true, 'marks_obtained' => 10]);
    StudentAnswer::create(['paper_attempt_id' => $ab1->id, 'question_id' => $q2->id, 'selected_option_id' => null, 'is_correct' => false, 'marks_obtained' => 0]);
    StudentAnswer::create(['paper_attempt_id' => $ab1->id, 'question_id' => $q3->id, 'selected_option_id' => null, 'is_correct' => false, 'marks_obtained' => 5]);

    return compact('tutor', 'cohortA', 'cohortB', 'paper', 'english', 'maths', 'verbal', 's1', 's2', 's3', 's4');
}

test('non-admin users cannot access cohort report endpoints', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'coh_stu_unauth']);
    $tutor = User::factory()->create(['role' => 'tutor', 'username' => 'coh_tut_unauth']);

    $this->get(route('admin.cohort-report.index'))->assertRedirect();
    $this->actingAs($student)->get(route('admin.cohort-report.index'))->assertStatus(403);
    $this->actingAs($tutor)->get(route('admin.cohort-report.index'))->assertStatus(403);
    $this->actingAs($student)->getJson(route('admin.cohort-report.data'))->assertStatus(403);
    $this->actingAs($student)->getJson(route('admin.cohort-report.compare', ['paper_id' => 1, 'cohort_a' => 'all', 'cohort_b' => 'all']))->assertStatus(403);
    $this->actingAs($student)->get(route('admin.cohort-report.export-pdf', ['paper_id' => 1]))->assertStatus(403);
    $this->actingAs($student)->get(route('admin.cohort-report.export-csv', ['paper_id' => 1]))->assertStatus(403);
    $this->actingAs($student)->postJson(route('admin.cohort-report.share-teachers'), ['paper_id' => 1, 'email' => 'x@example.com'])->assertStatus(403);
});

test('admin can view cohort report page and receive real-time KPIs, pie charts, question difficulty, and leaderboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'coh_admin']);
    $data = buildCohortScenario();

    $pageRes = $this->actingAs($admin)->get(route('admin.cohort-report.index', [
        'cohort_id' => $data['cohortA']->id,
        'paper_id'  => $data['paper']->id,
    ]));

    $pageRes->assertStatus(200);
    $pageRes->assertSee('Cohort Performance Report');
    $pageRes->assertSee('Detailed Cohort Performance (Pie Charts)');
    $pageRes->assertSee('Question Difficulty &amp; Cohort Success Rate', false);
    $pageRes->assertSee('Student Performance Directory');
    $pageRes->assertSee('Priya Patel');

    $jsonRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.data', [
        'cohort_id' => $data['cohortA']->id,
        'paper_id'  => $data['paper']->id,
    ]));

    $jsonRes->assertStatus(200);
    $report = $jsonRes->json('report');

    // Cohort A: 3 completed (28, 20, 10 => avg 19.3 / 30 => 64.3%), 1 not started => 75% completion
    expect($report['cohort']['name'])->toBe('Grade 9 - Cohort A');
    expect($report['cohort']['student_count'])->toBe(4);
    expect($report['cohort']['completed_count'])->toBe(3);

    expect($report['kpis']['avg_score'])->toBe('19.3');
    expect($report['kpis']['max_score'])->toBe('30');
    expect($report['kpis']['pass_rate'])->toBe('66.7');
    expect($report['kpis']['passed_count'])->toBe(2);
    expect($report['kpis']['pass_mark'])->toBe('15');
    expect($report['kpis']['highest_score'])->toBe('28');
    expect($report['kpis']['lowest_score'])->toBe('10');
    expect($report['kpis']['highest_student_name'])->toBe('Priya Patel');
    expect($report['kpis']['lowest_student_name'])->toBe('Noah Williams');
    expect($report['kpis']['completion_rate'])->toBe('75');
    expect($report['kpis']['delta_context'])->toBe('vs Grade 9 - Cohort B');

    // 4 Pie Charts data integrity
    expect($report['score_range_distribution'])->toHaveCount(5);
    expect(collect($report['score_range_distribution'])->sum('count'))->toBe(3);
    expect($report['pass_fail_breakdown']['passed_count'])->toBe(2);
    expect($report['pass_fail_breakdown']['failed_count'])->toBe(1);
    expect($report['topic_mastery_distribution'])->toHaveCount(3);
    expect($report['performance_tier_breakdown']['total_students'])->toBe(3);
    expect(collect($report['performance_tier_breakdown']['tiers'])->pluck('count')->all())->toBe([1, 0, 1, 1]);

    // Question Difficulty & Cohort Success Rate (Q1: 100% good, Q2: 33% critical, Q3: 60% review)
    $qStats = $report['question_analysis'];
    expect($qStats)->toHaveCount(3);
    expect($qStats[0]['q_label'])->toBe('Q1');
    expect($qStats[0]['success_rate'])->toBe(100);
    expect($qStats[0]['status_tier'])->toBe('good');
    expect($qStats[1]['q_label'])->toBe('Q2');
    expect($qStats[1]['success_rate'])->toBe(33);
    expect($qStats[1]['status_tier'])->toBe('critical');
    expect($qStats[1]['sub_label'])->toContain('Percentages');
    expect($qStats[2]['q_label'])->toBe('Q3');
    expect($qStats[2]['success_rate'])->toBe(60);
    expect($qStats[2]['status_tier'])->toBe('review');

    // Leaderboard order & subject strengths
    $lb = $report['leaderboard'];
    expect($lb)->toHaveCount(4);
    expect($lb[0]['student_name'])->toBe('Priya Patel');
    expect($lb[0]['rank_display'])->toBe('#1');
    expect($lb[0]['subject_strengths'])->toContain('English');
    expect($lb[0]['report_url'])->toContain('student_id=' . $data['s1']->id);
    expect($lb[3]['student_name'])->toBe('Chloe Brooks');
    expect($lb[3]['status_key'])->toBe('not_started');
});

test('admin can filter cohort report by subject and compare two cohorts', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'coh_admin_filter']);
    $data = buildCohortScenario();

    // Filter by Maths & Number Reasoning only (Q2: 10 marks max; Priya=10, Aarav=0, Noah=0)
    $mathRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.data', [
        'cohort_id'  => $data['cohortA']->id,
        'paper_id'   => $data['paper']->id,
        'subject_id' => $data['maths']->id,
    ]));

    $mathRes->assertStatus(200);
    $mathReport = $mathRes->json('report');
    expect($mathReport['paper']['total_questions'])->toBe(1);
    expect($mathReport['paper']['total_marks'])->toBe('10');
    expect($mathReport['kpis']['avg_score'])->toBe('3.3');
    expect($mathReport['question_analysis'])->toHaveCount(1);
    expect($mathReport['question_analysis'][0]['subject_name'])->toBe('Maths & Number Reasoning');

    // Compare Cohort A vs Cohort B
    $compareRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.compare', [
        'paper_id' => $data['paper']->id,
        'cohort_a' => (string) $data['cohortA']->id,
        'cohort_b' => (string) $data['cohortB']->id,
    ]));

    $compareRes->assertStatus(200);
    $cmp = $compareRes->json();
    expect($cmp['cohort_a']['cohort']['name'])->toBe('Grade 9 - Cohort A');
    expect($cmp['cohort_b']['cohort']['name'])->toBe('Grade 9 - Cohort B');
    expect((float) $cmp['deltas']['avg_pct_diff'])->toBeGreaterThan(0.0);
});

test('admin can export cohort report pdf, csv, and share with teachers via email', function () {
    Mail::fake();
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'coh_admin_export']);
    $data = buildCohortScenario();

    $pdfRes = $this->actingAs($admin)->get(route('admin.cohort-report.export-pdf', [
        'cohort_id' => $data['cohortA']->id,
        'paper_id'  => $data['paper']->id,
    ]));
    $pdfRes->assertStatus(200);
    $pdfRes->assertHeader('Content-Type', 'application/pdf');
    $pdfBytes = $pdfRes->getContent();
    expect($pdfBytes)->toStartWith('%PDF-1.4');
    expect($pdfBytes)->toContain('Cohort Performance Report');
    expect($pdfBytes)->toContain('%%EOF');

    $csvRes = $this->actingAs($admin)->get(route('admin.cohort-report.export-csv', [
        'cohort_id' => $data['cohortA']->id,
        'paper_id'  => $data['paper']->id,
    ]));
    $csvRes->assertStatus(200);
    expect($csvRes->headers->get('Content-Type'))->toContain('text/csv');
    $csvContent = $csvRes->getContent();
    expect($csvContent)->toContain('Priya Patel');
    expect($csvContent)->toContain('Subject Strengths');

    $mailRes = $this->actingAs($admin)->postJson(route('admin.cohort-report.share-teachers'), [
        'cohort_id'      => (string) $data['cohortA']->id,
        'paper_id'       => $data['paper']->id,
        'teacher_emails' => [$data['tutor']->email],
        'email'          => 'head.of.year@example.com',
        'custom_note'    => 'Please review Q2 Percentages with Cohort A.',
    ]);

    $mailRes->assertStatus(200);
    Mail::assertSent(CohortReportMail::class, function (CohortReportMail $mail) use ($data) {
        return $mail->hasTo($data['tutor']->email)
            && $mail->hasTo('head.of.year@example.com')
            && $mail->customNote === 'Please review Q2 Percentages with Cohort A.'
            && count($mail->attachments()) === 1;
    });
});

test('cohort report handles year group cohorts, empty cohorts, and attempts without per-question answers', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'coh_admin_edge']);
    $data = buildCohortScenario();

    $yg = YearGroup::where('value', 'Year 9')->firstOrFail();

    // Year group cohort combines Cohort A (4) + Cohort B (1) = 5 students, 4 completed
    $ygRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.data', [
        'cohort_id' => 'yg:' . $yg->id,
        'paper_id'  => $data['paper']->id,
    ]));
    $ygRes->assertStatus(200);
    $ygReport = $ygRes->json('report');
    expect($ygReport['cohort']['name'])->toBe('Year 9');
    expect($ygReport['cohort']['student_count'])->toBe(5);
    expect($ygReport['cohort']['completed_count'])->toBe(4);
    expect($ygReport['kpis']['completion_rate'])->toBe('80');

    // Empty class with no students
    $emptyClass = Classes::create([
        'name'          => 'Grade 10 - Empty',
        'group_year'    => 'Year 10',
        'academic_year' => '2026-2027',
        'is_active'     => true,
    ]);
    $emptyRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.data', [
        'cohort_id' => (string) $emptyClass->id,
        'paper_id'  => $data['paper']->id,
    ]));
    $emptyRes->assertStatus(200);
    expect($emptyRes->json('report.kpis.has_completed'))->toBeFalse();
    expect($emptyRes->json('report.question_analysis.0.status_tier'))->toBe('neutral');

    // Legacy / summary-only attempt (no student_answers rows) in its own class
    $legacyClass = Classes::create([
        'name'          => 'Grade 9 - Legacy',
        'group_year'    => 'Year 9',
        'academic_year' => '2026-2027',
        'is_active'     => true,
    ]);
    $legacyStu = User::factory()->create(['role' => 'student', 'name' => 'Legacy Stu', 'username' => 'leg_stu']);
    $legacyClass->students()->attach([$legacyStu->id]);
    PaperAttempt::create([
        'user_id'         => $legacyStu->id,
        'paper_id'        => $data['paper']->id,
        'status'          => 'completed',
        'time_spent'      => 1200,
        'score'           => 24,
        'max_score'       => 30,
        'correct_answers' => 2,
        'total_questions' => 3,
        'completed_at'    => now(),
    ]);

    $legRes = $this->actingAs($admin)->getJson(route('admin.cohort-report.data', [
        'cohort_id' => (string) $legacyClass->id,
        'paper_id'  => $data['paper']->id,
    ]));
    $legRes->assertStatus(200);
    expect($legRes->json('report.kpis.has_completed'))->toBeTrue();
    expect($legRes->json('report.kpis.avg_score'))->toBe('24');
    expect($legRes->json('report.question_analysis.0.status_tier'))->toBe('neutral');
});
