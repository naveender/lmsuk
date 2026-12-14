<?php

namespace App\Http\Controllers;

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

        if ($user->isStudent()) {
            $user->load('studentDetail');
        } elseif ($user->isParent()) {
            $user->load('parentDetail');
        }

        return view('account.index', compact('user'));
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
            if ($studentDetail) {
                $studentDetail->update([
                    'student_phone' => $validated['student_phone'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                ]);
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

        return redirect()->route('account.index')->with('success', 'Password changed successfully.');
    }
}
