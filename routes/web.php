<?php

use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LogsController;
use App\Http\Controllers\ManualBackupManagerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\EditProfileController;
use App\Http\Controllers\AccountController;

use App\Http\Controllers\Admin\UsersController as AdminUsersController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\ParentController as AdminParentController;

use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Admin\PaperController as AdminPaperController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\CohortReportController as AdminCohortReportController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Tutor\HomeController as TutorHomeController;
use App\Http\Controllers\Student\HomeController as StudentHomeController;
use App\Http\Controllers\Student\LessonsController as StudentLessonsController;
use App\Http\Controllers\Student\AnalyticsController as StudentAnalyticsController;
use App\Http\Controllers\Student\AssessmentController as StudentAssessmentsController;
use App\Http\Controllers\Student\FocusAreasController as StudentFocusAreasController;
use App\Http\Controllers\Student\AnnouncementsController as StudentAnnouncementsController;
use App\Http\Controllers\Student\CentreTestScoreController as StudentCentreTestScoreController;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Support\Facades\Route;
use SebastianBergmann\CodeCoverage\Report\Html\Dashboard;

Route::get('/', function () {
    return view('auth.login');
});
Route::post('/register/check-username', [App\Http\Controllers\Auth\RegisterUsernameController::class, 'check'])
    ->middleware('throttle:username-check')
    ->name('register.check-username');
// Route::get('/register', function () {
//     return view('auth.register');
// });

Route::middleware(['auth'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Account & Profile Management
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::get('/edit-profile', [AccountController::class, 'index'])->name('edit-profile');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.updateProfile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])
        ->middleware('throttle:password-update')
        ->name('account.updatePassword');
});

// Dashboard redirect after login
Route::get('/dashboard', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect('/login');
    }

    return match ($user->role) {
        'admin' => redirect('/admin/dashboard'),
        'student' => redirect('/student/dashboard'),
        'parent' => redirect('/parent/dashboard'),
        'tutor' => redirect('/tutor/dashboard'),
        default => abort(403),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

// Admin
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/logs', [LogsController::class, 'index'])->name('logs');
    Route::get('/admin/dashboard', [AdminHomeController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/topics', [TopicController::class, 'index'])->name('topics');
    Route::get('/admin/topics/{topic}/tree', [TopicController::class, 'tree'])->name('topics.tree');
    Route::get('/admin/add-topic', [TopicController::class, 'add'])->name('add.topic');
    Route::post('/admin/topics', [TopicController::class, 'store'])->name('topics.store');
    Route::get('/admin/topics/{topic}/edit', [TopicController::class, 'edit'])->name('topics.edit');
    Route::put('/admin/topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
    Route::delete('/admin/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');
    
    // Classes
    Route::resource('admin/classes', \App\Http\Controllers\Admin\ClassesController::class)->names([
        'index' => 'admin.classes.index',
        'create' => 'admin.classes.create',
        'store' => 'admin.classes.store',
        'edit' => 'admin.classes.edit',
        'update' => 'admin.classes.update',
        'destroy' => 'admin.classes.destroy',
    ]);
    Route::get('admin/classes/{class}/students', [\App\Http\Controllers\Admin\ClassesController::class, 'students'])->name('admin.classes.students');
    Route::post('admin/classes/{class}/students/add', [\App\Http\Controllers\Admin\ClassesController::class, 'addStudents'])->name('admin.classes.students.add');
    Route::post('admin/classes/{class}/students/remove/{student}', [\App\Http\Controllers\Admin\ClassesController::class, 'removeStudent'])->name('admin.classes.students.remove');

    // Year Groups
    Route::resource('admin/year-groups', \App\Http\Controllers\Admin\YearGroupController::class)->names([
        'index' => 'admin.year-groups.index',
        'create' => 'admin.year-groups.create',
        'store' => 'admin.year-groups.store',
        'edit' => 'admin.year-groups.edit',
        'update' => 'admin.year-groups.update',
        'destroy' => 'admin.year-groups.destroy',
    ]);

    // Academic Years / Sessions
    Route::resource('admin/academic-years', \App\Http\Controllers\Admin\AcademicYearController::class)->names([
        'index' => 'admin.academic-years.index',
        'create' => 'admin.academic-years.create',
        'store' => 'admin.academic-years.store',
        'edit' => 'admin.academic-years.edit',
        'update' => 'admin.academic-years.update',
        'destroy' => 'admin.academic-years.destroy',
    ]);

    // Subjects
    Route::resource('admin/subjects', \App\Http\Controllers\Admin\SubjectsController::class)->names([
        'index' => 'admin.subjects.index',
        'create' => 'admin.subjects.create',
        'store' => 'admin.subjects.store',
        'edit' => 'admin.subjects.edit',
        'update' => 'admin.subjects.update',
        'destroy' => 'admin.subjects.destroy',
    ]);

    // Announcements
    Route::get('admin/announcements/{announcement}/stats', [\App\Http\Controllers\Admin\AnnouncementController::class, 'stats'])->name('admin.announcements.stats');
    Route::get('admin/announcements/{announcement}/audit-logs', [\App\Http\Controllers\Admin\AnnouncementController::class, 'auditLogs'])->name('admin.announcements.audit-logs');
    Route::resource('admin/announcements', \App\Http\Controllers\Admin\AnnouncementController::class)->names([
        'index' => 'admin.announcements.index',
        'create' => 'admin.announcements.create',
        'store' => 'admin.announcements.store',
        'edit' => 'admin.announcements.edit',
        'update' => 'admin.announcements.update',
        'destroy' => 'admin.announcements.destroy',
    ]);

    // Users Management
    Route::delete('admin/users/bulk-delete', [AdminUsersController::class, 'bulkDestroy'])->name('admin.users.bulk-delete');
    Route::patch('admin/users/bulk-status', [AdminUsersController::class, 'bulkStatus'])->name('admin.users.bulk-status');
    Route::patch('admin/users/bulk-restore', [AdminUsersController::class, 'bulkRestore'])->name('admin.users.bulk-restore');
    Route::patch('admin/users/{user}/toggle-status', [AdminUsersController::class, 'toggleStatus'])->name('admin.users.toggle-status');
    Route::patch('admin/users/{id}/restore', [AdminUsersController::class, 'restore'])->name('admin.users.restore');
    Route::resource('admin/users', AdminUsersController::class)->names([
        'index' => 'admin.users.index',
        'create' => 'admin.users.create',
        'store' => 'admin.users.store',
        'edit' => 'admin.users.edit',
        'update' => 'admin.users.update',
        'destroy' => 'admin.users.destroy',
    ]);

    Route::delete('admin/students/bulk-delete', [AdminStudentController::class, 'bulkDestroy'])->name('admin.students.bulk-delete');
    Route::patch('admin/students/bulk-status', [AdminStudentController::class, 'bulkStatus'])->name('admin.students.bulk-status');
    Route::patch('admin/students/bulk-restore', [AdminStudentController::class, 'bulkRestore'])->name('admin.students.bulk-restore');
    Route::patch('admin/students/{student}/toggle-status', [AdminStudentController::class, 'toggleStatus'])->name('admin.students.toggle-status');
    Route::patch('admin/students/{student}/assign-parent', [AdminStudentController::class, 'assignParent'])->name('admin.students.assign-parent');
    Route::patch('admin/students/{id}/restore', [AdminStudentController::class, 'restore'])->name('admin.students.restore');
    Route::resource('admin/students', AdminStudentController::class)->names([
        'index' => 'admin.students.index',
        'create' => 'admin.students.create',
        'store' => 'admin.students.store',
        'edit' => 'admin.students.edit',
        'update' => 'admin.students.update',
        'destroy' => 'admin.students.destroy',
    ]);

    Route::delete('admin/parents/bulk-delete', [AdminParentController::class, 'bulkDestroy'])->name('admin.parents.bulk-delete');
    Route::patch('admin/parents/bulk-status', [AdminParentController::class, 'bulkStatus'])->name('admin.parents.bulk-status');
    Route::patch('admin/parents/bulk-restore', [AdminParentController::class, 'bulkRestore'])->name('admin.parents.bulk-restore');
    Route::patch('admin/parents/{parent}/toggle-status', [AdminParentController::class, 'toggleStatus'])->name('admin.parents.toggle-status');
    Route::patch('admin/parents/{id}/restore', [AdminParentController::class, 'restore'])->name('admin.parents.restore');
    Route::resource('admin/parents', AdminParentController::class)->names([
        'index' => 'admin.parents.index',
        'create' => 'admin.parents.create',
        'store' => 'admin.parents.store',
        'show' => 'admin.parents.show',
        'edit' => 'admin.parents.edit',
        'update' => 'admin.parents.update',
        'destroy' => 'admin.parents.destroy',
    ]);

    // Parent-Student hierarchy management
    Route::post('admin/parents/{parent}/unlink-student/{student}', [AdminParentController::class, 'unlinkStudent'])->name('admin.parents.unlink-student');
    Route::post('admin/parents/{parent}/link-student', [AdminParentController::class, 'linkStudent'])->name('admin.parents.link-student');

    // Questions
    Route::get('admin/questions/get-topics/{subjectId?}', [AdminQuestionController::class, 'getTopics'])->name('admin.questions.get-topics');
    Route::get('admin/questions/get-subtopics/{topicId}', [AdminQuestionController::class, 'getSubtopics'])->name('admin.questions.get-subtopics');

    Route::post('admin/questions/upload-image', [AdminQuestionController::class, 'uploadImage'])->name('admin.questions.upload-image');
    Route::get('admin/questions/import', [AdminQuestionController::class, 'showImportForm'])->name('admin.questions.import-form');
    Route::post('admin/questions/import/parse', [AdminQuestionController::class, 'parseImportFile'])->name('admin.questions.import-parse');
    Route::post('admin/questions/import/stage', [AdminQuestionController::class, 'stageImportPreview'])->name('admin.questions.import-stage');
    Route::post('admin/questions/import/upload-image', [AdminQuestionController::class, 'uploadImportImage'])->name('admin.questions.import-upload-image');
    Route::post('admin/questions/import/process', [AdminQuestionController::class, 'processImportChunk'])->name('admin.questions.import-process');
    Route::get('admin/questions/import/sample', [AdminQuestionController::class, 'downloadSample'])->name('admin.questions.import-sample');
    Route::get('admin/questions/import/sample-docx-1', [AdminQuestionController::class, 'downloadSampleDocxTemplate1'])->name('admin.questions.import-sample-docx-1');
    Route::get('admin/questions/import/sample-docx-2', [AdminQuestionController::class, 'downloadSampleDocxTemplate2'])->name('admin.questions.import-sample-docx-2');
    Route::get('admin/questions/import/sample-docx-3', [AdminQuestionController::class, 'downloadSampleDocxTemplate3'])->name('admin.questions.import-sample-docx-3');
    Route::resource('admin/questions', AdminQuestionController::class)->names([
        'index'   => 'admin.questions.index',
        'create'  => 'admin.questions.create',
        'store'   => 'admin.questions.store',
        'edit'    => 'admin.questions.edit',
        'update'  => 'admin.questions.update',
        'destroy' => 'admin.questions.destroy',
    ]);

    // Exam Papers
    Route::resource('admin/papers', AdminPaperController::class)->names([
        'index'   => 'admin.papers.index',
        'create'  => 'admin.papers.create',
        'store'   => 'admin.papers.store',
        'edit'    => 'admin.papers.edit',
        'update'  => 'admin.papers.update',
        'destroy' => 'admin.papers.destroy',
    ]);
    Route::get('admin/papers/{paper}/preview', [AdminPaperController::class, 'preview'])->name('admin.papers.preview');
    Route::get('admin/papers/{paper}/assignments', [AdminPaperController::class, 'getAssignments'])->name('admin.papers.assignments');
    Route::post('admin/papers/{paper}/assign', [AdminPaperController::class, 'assign'])->name('admin.papers.assign');

    // Homework Management
    Route::get('admin/homeworks/{homework}/view-file', [\App\Http\Controllers\Admin\HomeworkController::class, 'viewFile'])->name('admin.homeworks.view-file');
    Route::get('admin/homeworks/{homework}/preview', [\App\Http\Controllers\Admin\HomeworkController::class, 'preview'])->name('admin.homeworks.preview');
    Route::get('admin/homeworks/{homework}/download', [\App\Http\Controllers\Admin\HomeworkController::class, 'download'])->name('admin.homeworks.download');
    Route::patch('admin/homeworks/{homework}/toggle-status', [\App\Http\Controllers\Admin\HomeworkController::class, 'toggleStatus'])->name('admin.homeworks.toggle-status');
    Route::resource('admin/homeworks', \App\Http\Controllers\Admin\HomeworkController::class)->names([
        'index'   => 'admin.homeworks.index',
        'create'  => 'admin.homeworks.create',
        'store'   => 'admin.homeworks.store',
        'edit'    => 'admin.homeworks.edit',
        'update'  => 'admin.homeworks.update',
        'destroy' => 'admin.homeworks.destroy',
    ]);

    // Courses Management
    Route::resource('admin/courses', \App\Http\Controllers\Admin\CourseController::class)->names([
        'index'   => 'admin.courses.index',
        'create'  => 'admin.courses.create',
        'store'   => 'admin.courses.store',
        'edit'    => 'admin.courses.edit',
        'update'  => 'admin.courses.update',
        'destroy' => 'admin.courses.destroy',
    ]);
    Route::get('admin/courses/{course}/papers', [\App\Http\Controllers\Admin\CourseController::class, 'managePapers'])->name('admin.courses.papers');
    Route::post('admin/courses/{course}/papers/add', [\App\Http\Controllers\Admin\CourseController::class, 'addPaper'])->name('admin.courses.papers.add');
    Route::delete('admin/courses/{course}/papers/remove/{paper}', [\App\Http\Controllers\Admin\CourseController::class, 'removePaper'])->name('admin.courses.papers.remove');

    // System Configurations Management
    Route::get('admin/system-configs', [\App\Http\Controllers\Admin\SystemConfigController::class, 'index'])->name('admin.system-configs.index');
    Route::post('admin/system-configs', [\App\Http\Controllers\Admin\SystemConfigController::class, 'update'])->name('admin.system-configs.update');
    Route::post('admin/system-configs/test-smtp', [\App\Http\Controllers\Admin\SystemConfigController::class, 'testSmtp'])->name('admin.system-configs.test-smtp');
    Route::post('admin/system-configs/test-wasabi', [\App\Http\Controllers\Admin\SystemConfigController::class, 'testWasabi'])->name('admin.system-configs.test-wasabi');
    Route::post('admin/system-configs/test-s3', [\App\Http\Controllers\Admin\SystemConfigController::class, 'testS3'])->name('admin.system-configs.test-s3');

    // Manage Files / Media Repository
    Route::get('admin/media-files/background-upload', function () {
        return view('admin.media-files.background-upload');
    })->name('admin.media-files.background-upload');
    Route::get('admin/media-files/upload-status', [\App\Http\Controllers\Admin\MediaFileController::class, 'uploadStatus'])->name('admin.media-files.upload-status');
    Route::post('admin/media-files/upload-chunk', [\App\Http\Controllers\Admin\MediaFileController::class, 'uploadChunk'])->name('admin.media-files.upload-chunk');
    Route::post('admin/media-files/upload-thumbnail', [\App\Http\Controllers\Admin\MediaFileController::class, 'uploadThumbnail'])->name('admin.media-files.upload-thumbnail');
    Route::get('admin/media-files/{media_file}/watch-progress', [\App\Http\Controllers\Admin\MediaFileController::class, 'watchProgress'])->name('admin.media-files.watch-progress');
    
    Route::resource('admin/media-files', \App\Http\Controllers\Admin\MediaFileController::class)->names([
        'index'   => 'admin.media-files.index',
        'create'  => 'admin.media-files.create',
        'store'   => 'admin.media-files.store',
        'show'    => 'admin.media-files.show',
        'edit'    => 'admin.media-files.edit',
        'update'  => 'admin.media-files.update',
        'destroy' => 'admin.media-files.destroy',
    ]);

    // Course Media Weekly Scheduler
    Route::get('admin/courses/{course}/media', [\App\Http\Controllers\Admin\CourseController::class, 'manageMedia'])->name('admin.courses.media');
    Route::post('admin/courses/{course}/media/add', [\App\Http\Controllers\Admin\CourseController::class, 'addMedia'])->name('admin.courses.media.add');
    Route::delete('admin/courses/{course}/media/remove/{media_file}', [\App\Http\Controllers\Admin\CourseController::class, 'removeMedia'])->name('admin.courses.media.remove');

    // Reports ("Create a Report" — Individual & Group Reports)
    Route::get('admin/reports', [AdminReportController::class, 'index'])->name('admin.reports.index');
    Route::get('admin/reports/data', [AdminReportController::class, 'fetchData'])->name('admin.reports.data');
    Route::post('admin/reports/regrade', [AdminReportController::class, 'regrade'])->name('admin.reports.regrade');
    Route::post('admin/reports/attempts/{attempt}/grade-question', [AdminReportController::class, 'gradeQuestion'])->name('admin.reports.grade-question');
    Route::get('admin/reports/export-pdf', [AdminReportController::class, 'exportPdf'])->name('admin.reports.export-pdf');
    Route::post('admin/reports/email-parents', [AdminReportController::class, 'emailParents'])->name('admin.reports.email-parents');

    Route::get('admin/reports/group/data', [AdminReportController::class, 'fetchGroupData'])->name('admin.reports.group.data');
    Route::get('admin/reports/group/export-pdf', [AdminReportController::class, 'exportGroupPdf'])->name('admin.reports.group.export-pdf');
    Route::get('admin/reports/group/export-csv', [AdminReportController::class, 'exportGroupCsv'])->name('admin.reports.group.export-csv');
    Route::post('admin/reports/group/email-summary', [AdminReportController::class, 'emailGroupSummary'])->name('admin.reports.group.email-summary');

    // Cohort Performance Report
    Route::get('admin/cohort-report', [AdminCohortReportController::class, 'index'])->name('admin.cohort-report.index');
    Route::get('admin/cohort-report/data', [AdminCohortReportController::class, 'fetchData'])->name('admin.cohort-report.data');
    Route::get('admin/cohort-report/compare', [AdminCohortReportController::class, 'compare'])->name('admin.cohort-report.compare');
    Route::get('admin/cohort-report/export-pdf', [AdminCohortReportController::class, 'exportPdf'])->name('admin.cohort-report.export-pdf');
    Route::get('admin/cohort-report/export-csv', [AdminCohortReportController::class, 'exportCsv'])->name('admin.cohort-report.export-csv');
    Route::post('admin/cohort-report/share-teachers', [AdminCohortReportController::class, 'shareWithTeachers'])->name('admin.cohort-report.share-teachers');
});

// Student
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
     Route::get('/student/dashboard', [StudentHomeController::class, 'index'])->name('student.dashboard');

     Route::get('/student/video-lessons-categories', [StudentLessonsController::class, 'index'])->name('student.videolessonscategories');
     Route::get('/student/video-lessons-list', [StudentLessonsController::class, 'lessionlist'])->name('student.videolessonslist');

     Route::get('/student/analytics', [StudentAnalyticsController::class, 'index'])->name('student.analytics');

     Route::get('/student/assessments', [StudentAssessmentsController::class, 'index'])->name('student.assessments');
     Route::get('/student/assessments/{subject}/topics', [StudentAssessmentsController::class, 'topics'])->name('student.assessments.topics');
     Route::get('/student/topics/{topic}/subtopics', [StudentAssessmentsController::class, 'subtopics'])->name('student.topics.subtopics');
     Route::post('/student/papers/{paper}/start', [StudentAssessmentsController::class, 'startTest'])->name('student.papers.start');
     Route::get('/student/attempts/{attempt}', [StudentAssessmentsController::class, 'takeTest'])->name('student.attempts.take');
     Route::post('/student/attempts/{attempt}/save', [StudentAssessmentsController::class, 'saveTest'])->name('student.attempts.save');
     Route::post('/student/attempts/{attempt}/pause', [StudentAssessmentsController::class, 'pauseTest'])->name('student.attempts.pause');
     Route::post('/student/attempts/{attempt}/submit', [StudentAssessmentsController::class, 'submitTest'])->name('student.attempts.submit');
     Route::get('/student/attempts/{attempt}/result', [StudentAssessmentsController::class, 'result'])->name('student.attempts.result');
     Route::get('/student/focus-areas', [StudentFocusAreasController::class, 'index'])->name('student.focusareas');
     Route::get('/student/announcements', [StudentAnnouncementsController::class, 'index'])->name('student.announcements');
     Route::post('/student/announcements/{announcement}/view', [StudentAnnouncementsController::class, 'view'])->name('student.announcements.view');
     Route::get('/student/centretestscores', [StudentCentreTestScoreController::class, 'index'])->name('student.centretestscores');
     Route::get('/student/weeklytests', [StudentAssessmentsController::class, 'weeklyTests'])->name('student.weeklytests');
     Route::get('/student/homeworks/{homework}/download', [StudentAssessmentsController::class, 'downloadHomework'])->name('student.homeworks.download');
     Route::post('/student/media/progress', [StudentAssessmentsController::class, 'updateVideoProgress'])->name('student.media.progress');
   
});

// Parent
Route::middleware(['auth', 'verified', 'role:parent'])->group(function () {
    Route::get('/parent/dashboard', function () {
        return view('parent.dashboard');
    })->name('parent.dashboard');
});
// Tutor
Route::middleware(['auth', 'verified', 'role:tutor'])->group(function () {
    Route::get('/tutor/dashboard', [TutorHomeController::class, 'index'])->name('tutor.dashboard');
    Route::get('/tutor/announcements', [\App\Http\Controllers\Tutor\AnnouncementsController::class, 'index'])->name('tutor.announcements');
    Route::post('/tutor/announcements/{announcement}/view', [\App\Http\Controllers\Tutor\AnnouncementsController::class, 'view'])->name('tutor.announcements.view');
});

Route::post('/change-theme', [HomeController::class, 'toggleTheme'])->name('change.theme');