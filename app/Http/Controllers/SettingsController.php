<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Preference keys non-admin users are permitted to view and update.
     */
    private const USER_PREF_KEYS = [
        'theme',
        'pref_announcements_email',
        'pref_assessments_email',
        'pref_sound_alerts',
        'pref_date_format',
    ];

    /**
     * Settings keys administrators may update via this settings page.
     */
    private const ADMIN_SETTING_KEYS = [
        'theme',
        'pref_announcements_email',
        'pref_assessments_email',
        'pref_sound_alerts',
        'pref_date_format',
        'site_name',
        'site_title',
        'support_email',
        'timezone',
        'maintenance_mode',
        'registration_enabled',
    ];

    /**
     * Display settings page.
     */
    public function index(SettingsService $service)
    {
        $user = auth()->user();
        $allSettings = $service->getAll();

        // Filter out sensitive admin credential groups (smtp, wasabi, s3) so non-admins only receive safe preference groups.
        $allowedGroups = $user->isAdmin()
            ? ['general', 'appearance', 'preferences', 'notifications', 'smtp', 'wasabi', 's3', 'backup']
            : ['general', 'appearance', 'preferences', 'notifications'];

        $settings = $allSettings instanceof \Illuminate\Support\Collection
            ? $allSettings->toBase()->only($allowedGroups)
            : array_intersect_key((array) $allSettings, array_flip($allowedGroups));

        return view('settings.index', compact('settings', 'user'));
    }

    /**
     * Update application or user preferences.
     */
    public function update(Request $request, SettingsService $service)
    {
        $user = auth()->user();
        $payload = $request->except(['_token', '_method']);
        $allowedKeys = $user->isAdmin() ? self::ADMIN_SETTING_KEYS : self::USER_PREF_KEYS;

        if (! empty(array_diff(array_keys($payload), $allowedKeys))) {
            abort(403, 'You are not authorized to modify these settings.');
        }

        // If theme is passed, persist to session
        if ($request->filled('theme')) {
            $theme = $request->input('theme');
            if (in_array($theme, ['light', 'dark'], true)) {
                session(['theme' => $theme]);
            }
        }

        $validated = $request->validate([
            'theme' => ['nullable', 'in:light,dark'],
            'pref_announcements_email' => ['nullable', 'in:0,1,true,false,on,off'],
            'pref_assessments_email' => ['nullable', 'in:0,1,true,false,on,off'],
            'pref_sound_alerts' => ['nullable', 'in:0,1,true,false,on,off'],
            'pref_date_format' => ['nullable', 'string', 'max:32'],
            'site_name' => ['nullable', 'string', 'max:120'],
            'site_title' => ['nullable', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'maintenance_mode' => ['nullable', 'in:0,1,true,false,on,off'],
            'registration_enabled' => ['nullable', 'in:0,1,true,false,on,off'],
        ]);

        if ($user->isAdmin()) {
            $data = array_intersect_key($validated, array_flip(self::ADMIN_SETTING_KEYS));
            if (! empty($data)) {
                $service->update($data);
            }
        }

        return back()->with('success', 'Settings updated successfully.');
    }

    /**
     * Backward-compatible profile redirect.
     */
    public function profile()
    {
        return redirect()->route('account.index');
    }
}
