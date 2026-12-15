<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ParentDetail;
use App\Models\StudentDetail;
use App\Models\User;
use App\Models\YearGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can view upgraded parent profile with full details, linked children, and unassigned students', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_parent_show']);

    $parent = User::factory()->create([
        'name' => 'Sarah Connor',
        'username' => 'sarah_connor',
        'email' => 'sarah@example.com',
        'role' => 'parent',
    ]);
    ParentDetail::create([
        'user_id' => $parent->id,
        'phone' => '07700900111',
        'alternate_phone' => '07700900222',
        'emergency_contact' => '07700900333',
        'relation' => 'Mother',
        'address' => '42 Maple Street, London',
    ]);

    $academicYear = AcademicYear::firstOrCreate(['name' => '2026-2027'], ['is_active' => true]);
    YearGroup::firstOrCreate(['value' => '6'], ['title' => 'Year 6', 'is_active' => true]);
    $class = Classes::create(['name' => 'Alpha 6A', 'group_year' => 'Year 6', 'academic_year' => '2026-2027', 'is_active' => true]);

    $linkedChild = User::factory()->create([
        'name' => "John O'Connor",
        'username' => 'john_oconnor',
        'email' => 'john@example.com',
        'role' => 'student',
    ]);
    StudentDetail::create([
        'user_id' => $linkedChild->id,
        'parent_id' => $parent->id,
        'date_of_birth' => '2015-05-10',
        'group_year' => '6',
        'academic_year' => (string) $academicYear->id,
        'region' => 'London',
        'student_phone' => '07700900444',
        'gender' => 'male',
    ]);
    $linkedChild->classes()->attach($class->id);

    $unassignedChild = User::factory()->create([
        'name' => 'Emily Watson',
        'username' => 'emily_w',
        'email' => 'emily@example.com',
        'role' => 'student',
    ]);
    StudentDetail::create([
        'user_id' => $unassignedChild->id,
        'parent_id' => null,
        'date_of_birth' => '2016-02-14',
        'group_year' => 'Year 5',
        'academic_year' => '2026-2027',
        'region' => 'Manchester',
        'gender' => 'female',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.parents.show', $parent->id));

    $response->assertStatus(200)
        ->assertSee('Sarah Connor')
        ->assertSee('42 Maple Street, London')
        ->assertSee('07700900111')
        ->assertSee('07700900222')
        ->assertSee('07700900333')
        ->assertSee("John O'Connor")
        ->assertSee('Year 6')
        ->assertDontSee('6th year')
        ->assertSee('2026-2027')
        ->assertSee('Alpha 6A')
        ->assertSee('Emily Watson')
        ->assertSee('Link an Existing Student');
});

test('parent profile handles soft deleted child user safely and allows linking and unlinking', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin_parent_ops']);

    $parent = User::factory()->create([
        'name' => 'David Miller',
        'username' => 'david_m',
        'email' => 'david@example.com',
        'role' => 'parent',
    ]);
    ParentDetail::create([
        'user_id' => $parent->id,
        'phone' => '07111222333',
        'relation' => 'Father',
    ]);

    $deletedChild = User::factory()->create(['role' => 'student', 'username' => 'deleted_kid']);
    StudentDetail::create([
        'user_id' => $deletedChild->id,
        'parent_id' => $parent->id,
        'date_of_birth' => '2014-01-01',
        'group_year' => 'Year 7',
        'academic_year' => '2026-2027',
        'region' => 'Leeds',
        'gender' => 'male',
    ]);
    $deletedChild->delete();

    $activeStudent = User::factory()->create([
        'name' => 'Mia Miller',
        'username' => 'mia_m',
        'email' => 'mia@example.com',
        'role' => 'student',
    ]);
    StudentDetail::create([
        'user_id' => $activeStudent->id,
        'parent_id' => null,
        'date_of_birth' => '2015-03-20',
        'group_year' => 'Year 6',
        'academic_year' => '2026-2027',
        'region' => 'Leeds',
        'gender' => 'female',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.parents.show', $parent->id))
        ->assertStatus(200)
        ->assertSee('No Children Linked Yet');

    $this->actingAs($admin)
        ->post(route('admin.parents.link-student', $parent->id), [
            'student_id' => $activeStudent->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('student_details', [
        'user_id' => $activeStudent->id,
        'parent_id' => $parent->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.parents.unlink-student', [$parent->id, $activeStudent->id]))
        ->assertRedirect();

    $this->assertDatabaseHas('student_details', [
        'user_id' => $activeStudent->id,
        'parent_id' => null,
    ]);
});

test('non-admin users cannot access parent profile page', function () {
    $student = User::factory()->create(['role' => 'student', 'username' => 'student_block_parent']);
    $parent = User::factory()->create(['role' => 'parent', 'username' => 'parent_target']);

    $this->actingAs($student)
        ->get(route('admin.parents.show', $parent->id))
        ->assertStatus(403);
});
