<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\BackupSetting;
use App\Models\Classes;
use App\Models\ParentDetail;
use App\Models\StudentDetail;
use App\Models\User;
use App\Models\YearGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_when_accessing_account_or_settings()
    {
        $response = $this->get(route('account.index'));
        $response->assertRedirect('/login');

        $response = $this->get(route('settings.index'));
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_account_page()
    {
        $user = User::factory()->create([
            'role' => 'student',
            'name' => 'Alice Smith',
            'email' => 'alice@test.com',
            'username' => 'alicesmith',
        ]);

        StudentDetail::create([
            'user_id' => $user->id,
            'student_phone' => '07123456789',
            'gender' => 'female',
        ]);

        $response = $this->actingAs($user)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee('Alice Smith');
        $response->assertSee('alicesmith');
        $response->assertSee('alice@test.com');
        $response->assertSee('07123456789');
    }

    public function test_edit_profile_alias_route_works()
    {
        $user = User::factory()->create([
            'role' => 'tutor',
            'name' => 'Tutor Dave',
        ]);

        $response = $this->actingAs($user)->get(route('edit-profile'));
        $response->assertStatus(200);
        $response->assertSee('Tutor Dave');
    }

    public function test_user_can_update_profile_information()
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'username' => 'originaluser',
            'email' => 'original@test.com',
            'role' => 'student',
        ]);

        $detail = StudentDetail::create([
            'user_id' => $user->id,
            'student_phone' => '1111111',
            'gender' => 'male',
        ]);

        $response = $this->actingAs($user)->put(route('account.updateProfile'), [
            'name' => 'Updated Name',
            'username' => 'updateduser',
            'email' => 'updated@test.com',
            'student_phone' => '9999999',
            'gender' => 'female',
            'date_of_birth' => '2010-05-15',
        ]);

        $response->assertRedirect(route('account.index'));
        $response->assertSessionHas('success', 'Profile information updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'username' => 'updateduser',
            'email' => 'updated@test.com',
        ]);

        $this->assertDatabaseHas('student_details', [
            'user_id' => $user->id,
            'student_phone' => '9999999',
            'gender' => 'female',
            'date_of_birth' => '2010-05-15',
        ]);
    }

    public function test_profile_update_validates_unique_email_and_username()
    {
        User::factory()->create([
            'username' => 'takenusername',
            'email' => 'taken@test.com',
        ]);

        $user = User::factory()->create([
            'username' => 'myuser',
            'email' => 'me@test.com',
        ]);

        $response = $this->actingAs($user)->put(route('account.updateProfile'), [
            'name' => 'New Name',
            'username' => 'takenusername',
            'email' => 'taken@test.com',
        ]);

        $response->assertSessionHasErrors(['username', 'email']);
    }

    public function test_user_can_update_password_with_correct_current_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $response = $this->actingAs($user)->put(route('account.updatePassword'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewSecretPassword456!',
            'password_confirmation' => 'NewSecretPassword456!',
        ]);

        $response->assertRedirect(route('account.index'));
        $response->assertSessionHas('success', 'Password changed successfully.');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecretPassword456!', $user->password));
    }

    public function test_user_cannot_update_password_with_wrong_current_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('CorrectPassword123!'),
        ]);

        $response = $this->actingAs($user)->put(route('account.updatePassword'), [
            'current_password' => 'WrongPassword!',
            'password' => 'NewSecretPassword456!',
            'password_confirmation' => 'NewSecretPassword456!',
        ]);

        $response->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('CorrectPassword123!', $user->password));
    }

    public function test_user_can_view_settings_page()
    {
        $user = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($user)->get(route('settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Appearance & Theme');
        $response->assertSee('Notification Preferences');
    }

    public function test_admin_can_view_system_settings_tab()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('settings.index'));

        $response->assertStatus(200);
        $response->assertSee('System & Backup Configuration');
        $response->assertSee('Storage Configuration');
    }

    public function test_user_can_update_settings_and_theme()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.update'), [
            'theme' => 'dark',
            'pref_announcements_email' => '1',
            'pref_sound_alerts' => '0',
        ]);

        $response->assertSessionHas('success', 'Settings updated successfully.');
        $response->assertSessionHas('theme', 'dark');
    }

    public function test_header_contains_account_and_settings_links()
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee(route('account.index'));
        $response->assertSee(route('settings.index'));
    }

    public function test_student_account_displays_class_group_year_academic_year_and_readonly_parent_info()
    {
        $academicYear = AcademicYear::firstOrCreate(
            ['name' => '2026-2027'],
            ['description' => 'Session 2026-2027', 'is_active' => true]
        );

        YearGroup::firstOrCreate(
            ['value' => '5'],
            ['title' => 'Year 5', 'description' => 'Year 5 cohort', 'is_active' => true]
        );

        $class = Classes::create([
            'name' => 'Class 5A',
            'group_year' => '5',
            'academic_year' => '2026-2027',
            'description' => 'Morning group',
            'is_active' => true,
        ]);

        $secondClass = Classes::create([
            'name' => 'Maths Booster',
            'group_year' => '5',
            'academic_year' => '2026-2027',
            'description' => 'Extension group',
            'is_active' => true,
        ]);

        $parent = User::factory()->create([
            'role' => 'parent',
            'name' => 'Jane Doe',
            'username' => 'janedoe',
            'email' => 'jane@parent.com',
        ]);

        ParentDetail::create([
            'user_id' => $parent->id,
            'phone' => '07111222333',
            'alternate_phone' => '07444555666',
            'emergency_contact' => 'John Doe - 07999888777',
            'address' => '123 Oak Street, London',
            'relation' => 'Mother',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'Leo Doe',
            'username' => 'leodoe',
            'email' => 'leo@student.com',
        ]);

        StudentDetail::create([
            'user_id' => $student->id,
            'parent_id' => $parent->id,
            'group_year' => '5',
            'academic_year' => (string) $academicYear->id,
            'region' => 'London',
            'student_phone' => '07888999000',
            'gender' => 'male',
            'date_of_birth' => '2015-05-15',
        ]);

        $student->classes()->sync([$class->id, $secondClass->id]);

        $response = $this->actingAs($student)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee('Academic Information');
        $response->assertSee('Class 5A');
        $response->assertSee('Maths Booster');
        $response->assertSee('Year 5');
        $response->assertSee('2026-2027');
        $response->assertSee('London');

        $response->assertSee('Parent / Guardian Information');
        $response->assertSee('Jane Doe');
        $response->assertSee('Mother');
        $response->assertSee('jane@parent.com');
        $response->assertSee('07111222333');
        $response->assertSee('07444555666');
        $response->assertSee('John Doe - 07999888777');
        $response->assertSee('123 Oak Street, London');
        $response->assertSee('Read-Only');

        // Ensure read-only academic and parent fields are not rendered as editable inputs
        $response->assertDontSee('name="group_year"', false);
        $response->assertDontSee('name="academic_year"', false);
        $response->assertDontSee('name="parent_id"', false);
        $response->assertDontSee('name="class_id"', false);
    }

    public function test_student_account_resolves_string_academic_year_and_group_year_values()
    {
        $class = Classes::create([
            'name' => 'Class 6B',
            'group_year' => 'Year 6',
            'academic_year' => '2025-2026',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'Maya Lin',
            'username' => 'mayalin',
            'email' => 'maya@student.com',
        ]);

        StudentDetail::create([
            'user_id' => $student->id,
            'group_year' => 'Year 6',
            'academic_year' => '2025-2026',
        ]);

        $student->classes()->sync([$class->id]);

        $response = $this->actingAs($student)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee('Class 6B');
        $response->assertSee('Year 6');
        $response->assertSee('2025-2026');
    }

    public function test_student_account_displays_empty_state_when_class_and_parent_are_unassigned()
    {
        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'New Student',
            'username' => 'newstudent',
            'email' => 'new@student.com',
        ]);

        StudentDetail::create([
            'user_id' => $student->id,
        ]);

        $response = $this->actingAs($student)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee('Not Assigned');
        $response->assertSee('No Parent / Guardian Linked');
    }

    public function test_student_cannot_overwrite_academic_or_parent_fields_via_profile_update()
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $otherParent = User::factory()->create(['role' => 'parent']);

        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'Student One',
            'username' => 'studentone',
            'email' => 'studentone@test.com',
        ]);

        StudentDetail::create([
            'user_id' => $student->id,
            'parent_id' => $parent->id,
            'group_year' => 'Year 5',
            'academic_year' => '2026-2027',
            'region' => 'London',
            'student_phone' => '07000111222',
            'gender' => 'male',
        ]);

        $response = $this->actingAs($student)->put(route('account.updateProfile'), [
            'name' => 'Student One Updated',
            'username' => 'studentone',
            'email' => 'studentone@test.com',
            'student_phone' => '07999000111',
            'gender' => 'male',
            'group_year' => 'Year 9',
            'academic_year' => '2030-2031',
            'parent_id' => $otherParent->id,
            'region' => 'Manchester',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('account.index'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Student One Updated',
            'role' => 'student',
        ]);

        $this->assertDatabaseHas('student_details', [
            'user_id' => $student->id,
            'parent_id' => $parent->id,
            'group_year' => 'Year 5',
            'academic_year' => '2026-2027',
            'region' => 'London',
            'student_phone' => '07999000111',
        ]);
    }

    public function test_parent_account_renders_parent_contact_fields_without_student_cards()
    {
        $parent = User::factory()->create([
            'role' => 'parent',
            'name' => 'Parent User',
            'username' => 'parentuser',
            'email' => 'parent@test.com',
        ]);

        ParentDetail::create([
            'user_id' => $parent->id,
            'phone' => '07123000456',
            'address' => '45 High Street',
            'relation' => 'Father',
        ]);

        $response = $this->actingAs($parent)->get(route('account.index'));

        $response->assertStatus(200);
        $response->assertSee('Parent Contact Details');
        $response->assertSee('07123000456');
        $response->assertSee('45 High Street');
        $response->assertDontSee('Academic Information');
        $response->assertDontSee('Parent / Guardian Information');
    }

    public function test_student_settings_preferences_persist_in_session_without_altering_global_settings()
    {
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->post(route('settings.update'), [
            'theme' => 'dark',
            'pref_announcements_email' => '0',
            'pref_assessments_email' => '1',
            'pref_sound_alerts' => '0',
            'pref_date_format' => 'Y-m-d',
        ]);

        $response->assertSessionHas('success', 'Settings updated successfully.');
        $response->assertSessionHas('theme', 'dark');
        $this->assertNull(BackupSetting::get('pref_date_format'));

        $page = $this->actingAs($student)->get(route('settings.index'));
        $page->assertStatus(200);
        $page->assertSee('1/3 Active');
        $page->assertSee('Dark Mode');
        $page->assertSee('<option value="Y-m-d" selected>', false);
    }

    public function test_admin_can_save_all_settings_including_backup_notification_fields()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $page = $this->actingAs($admin)->get(route('settings.index'));
        $page->assertStatus(200);
        $page->assertDontSee('name="storage_default_path"', false);

        $response = $this->actingAs($admin)->post(route('settings.update'), [
            'theme' => 'light',
            'pref_announcements_email' => '1',
            'pref_assessments_email' => '1',
            'pref_sound_alerts' => '1',
            'pref_date_format' => 'd/m/Y',
            'notification_email_enabled' => '1',
            'notification_email' => 'alerts@aspire.com',
        ]);

        $response->assertSessionHas('success', 'Settings updated successfully.');
        $this->assertSame('alerts@aspire.com', BackupSetting::get('notification_email'));
    }

    public function test_student_cannot_submit_admin_notification_email_key()
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('settings.update'), [
            'notification_email' => 'unauthorized@test.com',
        ])->assertStatus(403);
    }
}
