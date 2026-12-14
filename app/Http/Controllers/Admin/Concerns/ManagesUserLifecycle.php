<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait ManagesUserLifecycle
{
    /**
     * Build a base User query scoped by optional role and active/trashed status.
     */
    protected function buildUserLifecycleQuery(?string $role, ?string $status, array $with = []): Builder
    {
        $query = $status === 'trashed'
            ? User::onlyTrashed()->with($with)
            : User::with($with);

        if ($role !== null) {
            $query->where('role', $role);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query;
    }

    /**
     * Soft-delete a user and their associated student/parent detail records.
     */
    protected function softDeleteUserRecord(User $targetUser): void
    {
        if ($targetUser->studentDetail && ! $targetUser->studentDetail->trashed()) {
            $targetUser->studentDetail->delete();
        }
        if ($targetUser->parentDetail && ! $targetUser->parentDetail->trashed()) {
            $targetUser->parentDetail->delete();
        }
        if (! $targetUser->trashed()) {
            $targetUser->delete();
        }
    }

    /**
     * Restore a soft-deleted user and their associated student/parent detail records.
     */
    protected function restoreUserRecord(User $targetUser): void
    {
        $targetUser->load([
            'studentDetail' => fn ($q) => $q->withTrashed(),
            'parentDetail' => fn ($q) => $q->withTrashed(),
        ]);

        if ($targetUser->trashed()) {
            $targetUser->restore();
        }
        if ($targetUser->studentDetail && $targetUser->studentDetail->trashed()) {
            $targetUser->studentDetail->restore();
        }
        if ($targetUser->parentDetail && $targetUser->parentDetail->trashed()) {
            $targetUser->parentDetail->restore();
        }
    }

    /**
     * Check whether the target user is the currently authenticated user.
     */
    protected function isSelfAccount(User $targetUser): bool
    {
        return auth()->check() && (int) auth()->id() === (int) $targetUser->id;
    }

    /**
     * Return JSON for AJAX requests or redirect with a flash message.
     */
    protected function respondUserAction(
        Request $request,
        bool $success,
        string $message,
        ?string $redirectRoute = null,
        int $statusCode = 200,
        array $extra = []
    ) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(array_merge([
                'success' => $success,
                'message' => $message,
            ], $extra), $statusCode);
        }

        $flashKey = $success ? 'success' : 'error';

        return $redirectRoute
            ? redirect()->route($redirectRoute)->with($flashKey, $message)
            : redirect()->back()->with($flashKey, $message);
    }

    /**
     * Perform a bulk soft-delete for validated user IDs within a transaction.
     */
    protected function executeBulkSoftDelete(
        Request $request,
        ?string $role,
        string $redirectRoute,
        string $nounSingular,
        string $nounPlural,
        ?callable $beforeDelete = null
    ) {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $query = User::with(['studentDetail', 'parentDetail'])->whereIn('id', $validated['ids']);
        if ($role !== null) {
            $query->where('role', $role);
        }

        $users = $query->get()->reject(fn (User $u) => $this->isSelfAccount($u));

        if ($users->isEmpty()) {
            return $this->respondActionError($request, "No eligible {$nounPlural} selected for deletion.", $redirectRoute);
        }

        $deletedCount = DB::transaction(function () use ($users, $beforeDelete) {
            $count = 0;
            foreach ($users as $targetUser) {
                if ($beforeDelete) {
                    $beforeDelete($targetUser);
                }
                $this->softDeleteUserRecord($targetUser);
                $count++;
            }

            return $count;
        });

        $label = $deletedCount === 1 ? $nounSingular : $nounPlural;

        return $this->respondUserAction(
            $request,
            true,
            "{$deletedCount} {$label} soft-deleted successfully.",
            $redirectRoute,
            200,
            ['deleted_count' => $deletedCount]
        );
    }

    /**
     * Perform a bulk active/inactive status update for validated user IDs.
     */
    protected function executeBulkStatusUpdate(
        Request $request,
        ?string $role,
        string $redirectRoute,
        string $nounSingular,
        string $nounPlural
    ) {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $validated['is_active'];

        $query = User::whereIn('id', $validated['ids']);
        if ($role !== null) {
            $query->where('role', $role);
        }

        $users = $query->get()->reject(fn (User $u) => ! $isActive && $this->isSelfAccount($u));

        if ($users->isEmpty()) {
            return $this->respondActionError($request, "No eligible {$nounPlural} selected to update.", $redirectRoute);
        }

        $updatedCount = DB::transaction(function () use ($users, $isActive) {
            $count = 0;
            foreach ($users as $targetUser) {
                $targetUser->forceFill(['is_active' => $isActive])->save();
                $count++;
            }

            return $count;
        });

        $label = $updatedCount === 1 ? $nounSingular : $nounPlural;
        $stateText = $isActive ? 'activated' : 'deactivated';

        return $this->respondUserAction(
            $request,
            true,
            "{$updatedCount} {$label} {$stateText} successfully.",
            $redirectRoute,
            200,
            ['updated_count' => $updatedCount, 'is_active' => $isActive]
        );
    }

    /**
     * Perform a bulk restore of soft-deleted users for validated IDs.
     */
    protected function executeBulkRestore(
        Request $request,
        ?string $role,
        string $redirectRoute,
        string $nounSingular,
        string $nounPlural
    ) {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $query = User::onlyTrashed()->whereIn('id', $validated['ids']);
        if ($role !== null) {
            $query->where('role', $role);
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            return $this->respondActionError($request, "No soft-deleted {$nounPlural} selected for restore.", $redirectRoute);
        }

        $restoredCount = DB::transaction(function () use ($users) {
            $count = 0;
            foreach ($users as $targetUser) {
                $this->restoreUserRecord($targetUser);
                $count++;
            }

            return $count;
        });

        $label = $restoredCount === 1 ? $nounSingular : $nounPlural;

        return $this->respondUserAction(
            $request,
            true,
            "{$restoredCount} {$label} restored successfully.",
            $redirectRoute,
            200,
            ['restored_count' => $restoredCount]
        );
    }

    private function respondActionError(Request $request, string $message, string $redirectRoute)
    {
        return $this->respondUserAction($request, false, $message, $redirectRoute, 422);
    }
}
