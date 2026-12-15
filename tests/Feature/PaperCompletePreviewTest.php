<?php

use App\Livewire\Admin\PaperForm;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Course;
use App\Models\Paper;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Models\Week;
use App\Models\YearGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can preview complete unsaved paper in PaperForm with live metadata and ordered questions', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_preview_1']);
    $subject = Subject::create(['title' => 'Mathematics', 'is_active' => true]);
    $topic = Topic::create(['name' => 'Algebra', 'subject_id' => $subject->id, 'slug' => 'algebra']);
    $subtopic = Topic::create(['name' => 'Linear Equations', 'subject_id' => $subject->id, 'parent' => $topic->id, 'slug' => 'linear-equations']);
    $class = Classes::create(['name' => 'Year 6 Alpha', 'is_active' => true, 'group_year' => 'Year 6', 'academic_year' => '2026-2027']);
    $yearGroup = YearGroup::create(['title' => 'Year 6', 'value' => '6', 'is_active' => true]);
    AcademicYear::firstOrCreate(['name' => '2026-2027', 'is_active' => true]);
    $course = Course::create(['name' => 'Year 6 Mastery', 'is_active' => true]);
    $week = Week::create(['course_id' => $course->id, 'name' => 'Week 5', 'due_date' => '2026-08-15']);

    $q1 = Question::create([
        'title' => 'Solve 2x + 4 = 10',
        'description' => '<p>Find the value of <strong>x</strong>.</p>',
        'type' => 'single_choice_radio',
        'subject_id' => $subject->id,
        'topic_id' => $topic->id,
        'subtopic_id' => $subtopic->id,
        'difficulty' => 'easy',
        'marks' => 1,
        'explanation' => '<p>Subtract 4 from both sides, then divide by 2.</p>',
        'is_active' => true,
    ]);
    QuestionOption::create(['question_id' => $q1->id, 'option_text' => '3', 'is_correct' => true, 'sort_order' => 0]);
    QuestionOption::create(['question_id' => $q1->id, 'option_text' => '5', 'is_correct' => false, 'sort_order' => 1]);

    $q2 = Question::create([
        'title' => 'Complete the sentence',
        'description' => '<p>The square root of 16 is ___ and 3 squared is ___.</p>',
        'type' => 'fill_in_the_blanks',
        'subject_id' => $subject->id,
        'difficulty' => 'medium',
        'marks' => 1,
        'metadata' => ['blank_answers' => ['4', '9']],
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(PaperForm::class)
        ->set('type', 'exam')
        ->set('title', 'Autumn Algebra Assessment')
        ->set('instruction', '<p>Read carefully.</p><script>alert(1)</script>')
        ->set('subject_id', $subject->id)
        ->set('topic_id', $topic->id)
        ->set('subtopic_id', $subtopic->id)
        ->set('class_id', $class->id)
        ->set('year_group_id', $yearGroup->id)
        ->set('user_id', $admin->id)
        ->set('academic_year', '2026-2027')
        ->set('difficulty', 'hard')
        ->set('total_time', 45)
        ->set('default_marks', 3)
        ->set('shuffle_questions', true)
        ->set('allow_instant_feedback', true)
        ->set('course_id', $course->id)
        ->set('week_mode', 'existing')
        ->set('selected_week_id', $week->id)
        ->call('addQuestion', $q1->id)
        ->call('addQuestion', $q2->id)
        ->call('moveUp', 1) // Move $q2 to Question 1, $q1 to Question 2
        ->call('openPreview')
        ->assertSet('showPreviewModal', true)
        ->assertSee('Complete Paper Preview')
        ->assertSee('Autumn Algebra Assessment')
        ->assertSee('Unsaved Draft Preview')
        ->assertSee('Mathematics')
        ->assertSee('Algebra')
        ->assertSee('Linear Equations')
        ->assertSee('Year 6 Alpha')
        ->assertSee('45 mins')
        ->assertSee('6') // 2 questions * 3 default marks
        ->assertSee('Shuffle Questions')
        ->assertSee('Instant Feedback')
        ->assertSee('Year 6 Mastery')
        ->assertSee('Week 5')
        ->assertSee('Question 1 of 2')
        ->assertSee('Question 2 of 2')
        ->assertSee('Complete the sentence')
        ->assertSee('Solve 2x + 4 = 10')
        ->assertSee('Subtract 4 from both sides, then divide by 2.')
        ->assertDontSee('<script>alert(1)</script>', false);

    // Ensure Question 2 (moved up) appears before Question 1 in the preview sheet
    $html = $component->html();
    expect(strpos($html, 'Complete the sentence'))->toBeLessThan(strpos($html, 'Solve 2x + 4 = 10'));

    // Closing preview preserves live unsaved form values
    $component
        ->call('closePreview')
        ->assertSet('showPreviewModal', false)
        ->assertSet('title', 'Autumn Algebra Assessment')
        ->assertSet('selectedQuestionIds', [$q2->id, $q1->id]);
});

test('admin can preview empty unsaved paper cleanly on create', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_preview_empty']);

    Livewire::actingAs($admin)
        ->test(PaperForm::class)
        ->call('openPreview')
        ->assertSet('showPreviewModal', true)
        ->assertSee('Untitled Exam Paper')
        ->assertSee('No Questions Added Yet')
        ->assertSee('No questions have been added to this paper yet.');
});

test('admin create page renders preview complete paper triggers', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_create_page']);

    $this->actingAs($admin)
        ->get(route('admin.papers.create'))
        ->assertStatus(200)
        ->assertSee('Preview Complete Paper');
});

test('admin can preview saved paper across all question types via dedicated preview route', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_saved_preview']);
    $subject = Subject::create(['title' => 'Science', 'is_active' => true]);
    $class = Classes::create(['name' => 'Class 7B', 'is_active' => true, 'group_year' => 'Year 7', 'academic_year' => '2026-2027']);
    $yearGroup = YearGroup::create(['title' => 'Year 7', 'value' => '7', 'is_active' => true]);

    $paper = Paper::create([
        'type' => 'quiz',
        'title' => 'Comprehensive Science Quiz',
        'instruction' => '<p>Answer every question.</p>',
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'year_group_id' => $yearGroup->id,
        'user_id' => $admin->id,
        'academic_year' => '2026-2027',
        'difficulty' => 'medium',
        'total_time' => 30,
        'default_marks' => 2,
    ]);

    $matchingQ = Question::create([
        'title' => 'Match elements to symbols',
        'type' => 'matching_drag_drop',
        'subject_id' => $subject->id,
        'difficulty' => 'easy',
        'marks' => 1,
        'metadata' => [
            'matching_pairs' => [
                ['left' => 'Hydrogen', 'right' => 'H'],
                ['left' => 'Oxygen', 'right' => 'O'],
            ],
        ],
        'is_active' => true,
    ]);

    $essayQ = Question::create([
        'title' => 'Explain photosynthesis',
        'type' => 'free_text',
        'subject_id' => $subject->id,
        'difficulty' => 'hard',
        'marks' => 1,
        'metadata' => ['word_limit' => 250],
        'is_active' => true,
    ]);

    $uploadQ = Question::create([
        'title' => 'Upload lab diagram',
        'type' => 'file_upload',
        'subject_id' => $subject->id,
        'difficulty' => 'medium',
        'marks' => 1,
        'metadata' => ['allowed_file_types' => ['pdf', 'jpg'], 'max_file_size' => 10],
        'is_active' => true,
    ]);

    $paper->questions()->attach([
        $matchingQ->id => ['sort_order' => 0, 'marks' => 2],
        $essayQ->id => ['sort_order' => 1, 'marks' => 2],
        $uploadQ->id => ['sort_order' => 2, 'marks' => 2],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.papers.preview', $paper->id))
        ->assertStatus(200)
        ->assertSee('Comprehensive Science Quiz')
        ->assertSee('Answer every question.')
        ->assertSee('Match elements to symbols')
        ->assertSee('Hydrogen')
        ->assertSee('Explain photosynthesis')
        ->assertSee('Max 250 words')
        ->assertSee('Upload lab diagram')
        ->assertSee('PDF, JPG')
        ->assertSee('10 MB');

    $this->actingAs($admin)
        ->get(route('admin.papers.index'))
        ->assertStatus(200)
        ->assertSee(route('admin.papers.preview', $paper->id))
        ->assertSee(route('admin.papers.edit', $paper->id))
        ->assertSee('btn-table-action action-view', false)
        ->assertSee('btn-table-action action-assign btn-assign-paper', false)
        ->assertSee('btn-table-action action-edit', false)
        ->assertSee('btn-table-action action-delete', false);
});

test('admin can preview multiple choice, dropdown, picture choice, and matching text questions on edit page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_edit_preview']);
    $subject = Subject::create(['title' => 'English', 'is_active' => true]);
    $class = Classes::create(['name' => 'Class 8A', 'is_active' => true, 'group_year' => 'Year 8', 'academic_year' => '2026-2027']);
    $yearGroup = YearGroup::create(['title' => 'Year 8', 'value' => '8', 'is_active' => true]);

    $paper = Paper::create([
        'type' => 'test',
        'title' => 'Grammar & Comprehension',
        'subject_id' => $subject->id,
        'class_id' => $class->id,
        'year_group_id' => $yearGroup->id,
        'user_id' => $admin->id,
        'academic_year' => '2026-2027',
        'difficulty' => 'easy',
        'total_time' => 25,
        'default_marks' => 2,
    ]);

    $multiQ = Question::create([
        'title' => 'Select all nouns',
        'type' => 'multiple_choice',
        'subject_id' => $subject->id,
        'difficulty' => 'easy',
        'marks' => 1,
        'is_active' => true,
    ]);
    QuestionOption::create(['question_id' => $multiQ->id, 'option_text' => 'Apple', 'is_correct' => true, 'sort_order' => 0]);
    QuestionOption::create(['question_id' => $multiQ->id, 'option_text' => 'Run', 'is_correct' => false, 'sort_order' => 1]);
    QuestionOption::create(['question_id' => $multiQ->id, 'option_text' => 'London', 'is_correct' => true, 'sort_order' => 2]);

    $dropdownQ = Question::create([
        'title' => 'Pick the verb',
        'type' => 'single_choice_dropdown',
        'subject_id' => $subject->id,
        'difficulty' => 'easy',
        'marks' => 1,
        'is_active' => true,
    ]);
    QuestionOption::create(['question_id' => $dropdownQ->id, 'option_text' => 'Swiftly', 'is_correct' => false, 'sort_order' => 0]);
    QuestionOption::create(['question_id' => $dropdownQ->id, 'option_text' => 'Sprinted', 'is_correct' => true, 'sort_order' => 1]);

    $picQ = Question::create([
        'title' => 'Identify the triangle',
        'type' => 'picture_choice',
        'subject_id' => $subject->id,
        'difficulty' => 'easy',
        'marks' => 1,
        'image' => 'questions/shape-prompt.png',
        'is_active' => true,
    ]);
    QuestionOption::create(['question_id' => $picQ->id, 'option_text' => 'Triangle', 'option_image' => 'question_options/tri.png', 'is_correct' => true, 'sort_order' => 0]);
    QuestionOption::create(['question_id' => $picQ->id, 'option_text' => 'Square', 'option_image' => 'question_options/sq.png', 'is_correct' => false, 'sort_order' => 1]);

    $matchTextQ = Question::create([
        'title' => 'Match word to antonym',
        'type' => 'matching_text',
        'subject_id' => $subject->id,
        'difficulty' => 'medium',
        'marks' => 1,
        'metadata' => [
            'matching_pairs' => [
                ['left' => 'Hot', 'right' => 'Cold'],
                ['left' => 'Light', 'right' => 'Dark'],
            ],
        ],
        'is_active' => true,
    ]);

    $paper->questions()->attach([
        $multiQ->id => ['sort_order' => 0, 'marks' => 2],
        $dropdownQ->id => ['sort_order' => 1, 'marks' => 2],
        $picQ->id => ['sort_order' => 2, 'marks' => 2],
        $matchTextQ->id => ['sort_order' => 3, 'marks' => 2],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.papers.edit', $paper->id))
        ->assertStatus(200)
        ->assertSee('Preview Complete Paper');

    Livewire::actingAs($admin)
        ->test(PaperForm::class, ['paper' => $paper])
        ->set('title', 'Grammar & Comprehension Updated')
        ->call('openPreview')
        ->assertSet('showPreviewModal', true)
        ->assertSee('Grammar & Comprehension Updated')
        ->assertSee('Live Edit Preview')
        ->assertSee('Select all nouns')
        ->assertSee('Apple')
        ->assertSee('London')
        ->assertSee('Pick the verb')
        ->assertSee('Sprinted')
        ->assertSee('Identify the triangle')
        ->assertSee('question_options/tri.png')
        ->assertSee('questions/shape-prompt.png')
        ->assertSee('Match word to antonym')
        ->assertSee('Cold')
        ->assertSee('Dark');
});

test('non-admin users are blocked from paper preview actions and routes', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'student_preview_blocked']);
    $paper = Paper::create(['title' => 'Protected Paper', 'type' => 'test']);

    $this->actingAs($student)
        ->get(route('admin.papers.preview', $paper->id))
        ->assertStatus(403);
});
