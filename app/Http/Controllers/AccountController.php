<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\YearGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    /**
     * Display the user's account and profile management page.
     */
    public function index()
    {
        $user = auth()->user();
        $studentAcademic = null;
        $parentInfo = null;

        if ($user->isStudent()) {
            $user->load([
                'studentDetail.parent.parentDetail',
                'classes',
            ]);

            $detail = $user->studentDetail;
            $classes = $user->classes ?? collect();

            $rawGroupYear = $detail?->group_year ?: $classes->first()?->group_year;
            $groupYearLabel = null;
            if (filled($rawGroupYear)) {
                $matchedYearGroup = YearGroup::where(function ($q) use ($rawGroupYear) {
                    $q->where('value', $rawGroupYear)
                        ->orWhere('title', $rawGroupYear);
                })->first()
                    ?? YearGroup::withTrashed()->where(function ($q) use ($rawGroupYear) {
                        $q->where('value', $rawGroupYear)
                            ->orWhere('title', $rawGroupYear);
                    })->first();
                $groupYearLabel = $matchedYearGroup?->title ?? (string) $rawGroupYear;
            }

            $rawAcademicYear = $detail?->academic_year ?: $classes->first()?->academic_year;
            $academicYearLabel = null;
            if (filled($rawAcademicYear)) {
                $rawAyString = trim((string) $rawAcademicYear);
                if (ctype_digit($rawAyString)) {
                    $matchedAcademicYear = AcademicYear::find((int) $rawAyString)
                        ?? AcademicYear::withTrashed()->find((int) $rawAyString);
                    $academicYearLabel = $matchedAcademicYear?->name ?? $rawAyString;
                } else {
                    $matchedAcademicYear = AcademicYear::where('name', $rawAyString)->first()
                        ?? AcademicYear::withTrashed()->where('name', $rawAyString)->first();
                    $academicYearLabel = $matchedAcademicYear?->name ?? $rawAyString;
                }
            }

            $studentAcademic = [
                'student_code' => 'STU' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
                'classes' => $classes,
                'group_year' => $groupYearLabel,
                'academic_year' => $academicYearLabel,
                'region' => $detail?->region,
            ];

            $parent = $detail?->parent;
            if ($parent) {
                $parentDetail = $parent->parentDetail;
                $parentInfo = [
                    'name' => $parent->name,
                    'username' => $parent->username,
                    'email' => $parent->email,
                    'relation' => $parentDetail?->relation ?: 'Parent / Guardian',
                    'phone' => $parentDetail?->phone,
                    'alternate_phone' => $parentDetail?->alternate_phone,
                    'emergency_contact' => $parentDetail?->emergency_contact,
                    'address' => $parentDetail?->address,
                    'is_active' => $parent->isActive(),
                ];
            }
        } elseif ($user->isParent()) {
            $user->load('parentDetail');
        }

        return view('account.index', compact('user', 'studentAcademic', 'parentInfo'));
    }

    /**
     * Update the user's basic profile details.
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Student specific fields
            'student_phone' => ['nullable', 'string', 'max:25'],
            'gender' => ['nullable', 'string', 'max:25'],
            'date_of_birth' => ['nullable', 'date'],
            // Parent specific fields
            'phone' => ['nullable', 'string', 'max:25'],
            'alternate_phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => strtolower($validated['email']),
        ]);

        if ($user->isStudent()) {
            $studentDetail = $user->studentDetail;
            $studentData = [
                'student_phone' => $validated['student_phone'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
            ];
            if ($studentDetail) {
                $studentDetail->update($studentData);
            } elseif (collect($studentData)->filter(fn ($value) => filled($value))->isNotEmpty()) {
                $user->studentDetail()->create($studentData);
            }
        } elseif ($user->isParent()) {
            $parentDetail = $user->parentDetail;
            if ($parentDetail) {
                $parentDetail->update([
                    'phone' => $validated['phone'] ?? null,
                    'alternate_phone' => $validated['alternate_phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'emergency_contact' => $validated['emergency_contact'] ?? null,
                ]);
            }
        }

        return redirect()->route('account.index')->with('success', 'Profile information updated successfully.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers(), 'confirmed'],
        ], [
            'current_password.current_password' => 'The provided current password does not match our records.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The new password must be at least 8 characters.',
        ]);

        $user = auth()->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('account.index')
            ->with('success', 'Password changed successfully.')
            ->with('tab', 'security');
    }
}
