<?php

namespace App\Support;

use Illuminate\Http\Request;

class SecurityHelper
{
    /**
     * Escape SQL LIKE wildcard characters so user search terms match literally.
     */
    public static function escapeLike(?string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $value);
    }

    /**
     * Validate a relative storage path has no traversal, null bytes, or disallowed prefixes.
     */
    public static function isSafeStoragePath(?string $path, array $allowedPrefixes = []): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $path) || str_contains($path, '..') || str_starts_with($path, '/')) {
            return false;
        }

        if (str_contains($path, '://')) {
            return false;
        }

        if ($allowedPrefixes === []) {
            return true;
        }

        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether an external endpoint URL resolves safely to a public network address (anti-SSRF).
     */
    public static function isSafePublicUrl(string $url, array $allowedSchemes = ['https']): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1f\x7f]/', $trimmed)) {
            return false;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, $allowedSchemes, true)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        // Literal IP check
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host);
        }

        if (! str_contains($host, '.')) {
            return false;
        }

        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (! self::isPublicIp($ip)) {
                    return false;
                }
            }
        }

        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $record) {
                $ip = $record['ipv6'] ?? null;
                if ($ip && ! self::isPublicIp($ip)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Sanitize redirect targets to strictly remain within the application origin (anti-Open-Redirect).
     */
    public static function sanitizeInternalRedirect(?string $url, Request $request, string $fallback = '/dashboard'): string
    {
        if ($url === null || trim($url) === '') {
            return $fallback;
        }

        $candidate = trim($url);
        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $candidate)) {
            return $fallback;
        }

        if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
            return $candidate;
        }

        $parts = parse_url($candidate);
        if (! is_array($parts) || empty($parts['host'])) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        if (strtolower($parts['host']) !== strtolower($request->getHost())) {
            return $fallback;
        }

        if (isset($parts['port']) && (int) $parts['port'] !== (int) $request->getPort()) {
            return $fallback;
        }

        $path = $parts['path'] ?? '/';
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $fallback;
        }

        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        return $path . $query . $fragment;
    }

    /**
     * Inspect uploaded media/binary bytes for embedded server-side code or active XSS scripts.
     */
    public static function containsDangerousPayload(string $bytes): bool
    {
        $sample = substr($bytes, 0, 8192);

        return preg_match('/<\?php|<\?=|<\s*script\b|<\s*svg\b|<!ENTITY|<!DOCTYPE\s+svg/i', $sample) === 1;
    }

    /**
     * Strip ASCII control characters, log-forging newlines, and dangerous strings from diagnostic text.
     */
    public static function sanitizeLogText(?string $value, int $maxLength = 255): string
    {
        $clean = preg_replace('/[\r\n\t\x00-\x1f\x7f]+/', ' ', (string) $value);
        return mb_substr(trim((string) $clean), 0, $maxLength);
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * Determine whether a student meets class, year-group, and academic-year visibility criteria.
     */
    public static function studentCanAccessScopedResource(
        \App\Models\User $student,
        mixed $classId,
        mixed $yearGroupId,
        mixed $academicYear
    ): bool {
        if ($student->role !== 'student') {
            return true;
        }

        $detail = $student->studentDetail;
        $classIds = $student->classes()->pluck('classes.id')->map(fn ($id) => (int) $id);

        if ($classId && ! $classIds->contains((int) $classId)) {
            return false;
        }

        $yearGroupIds = collect();
        if ($detail?->year_group_id) {
            $yearGroupIds->push((int) $detail->year_group_id);
        }

        $classGroupYears = $student->classes()->pluck('classes.group_year')->filter();
        if ($classGroupYears->isNotEmpty()) {
            $matchedYg = \App\Models\YearGroup::whereIn('value', $classGroupYears)
                ->orWhereIn('title', $classGroupYears)
                ->pluck('id')
                ->map(fn ($id) => (int) $id);
            $yearGroupIds = $yearGroupIds->merge($matchedYg);
        }

        if ($yearGroupId && ! $yearGroupIds->unique()->contains((int) $yearGroupId)) {
            return false;
        }

        $studentAcademicYears = collect();
        $rawAcademicYears = collect([$detail?->academic_year])
            ->merge($student->classes()->pluck('classes.academic_year'))
            ->filter();

        foreach ($rawAcademicYears as $ay) {
            $studentAcademicYears->push((string) $ay);
            if (is_numeric($ay)) {
                $ayName = \App\Models\AcademicYear::find($ay)?->name;
                if ($ayName) {
                    $studentAcademicYears->push((string) $ayName);
                }
            } else {
                $ayId = \App\Models\AcademicYear::where('name', $ay)->value('id');
                if ($ayId) {
                    $studentAcademicYears->push((string) $ayId);
                }
            }
        }

        if ($academicYear !== null && $academicYear !== '' && ! $studentAcademicYears->unique()->contains((string) $academicYear)) {
            return false;
        }

        return true;
    }
}
