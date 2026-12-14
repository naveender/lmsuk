<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUserLifecycle;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersController extends Controller
{
    use ManagesUserLifecycle;

    public function index(Request $request)
    {
        $query = $this->buildUserLifecycleQuery(
            null,
            $request->input('status'),
            ['studentDetail.parent', 'parentDetail']
        );

        if ($request->filled('search')) {
            $search = \App\Support\SecurityHelper::escapeLike(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $trashedCount = User::onlyTrashed()->count();
        $users = $query->latest()->paginate(20);
        return view('admin.users.index', compact('users', 'trashedCount'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,student,parent,tutor',
            'is_active' => 'nullable|boolean',
        ]);

        $user = new User([
            'name' => $request->name,
            'username' => strtolower($request->username),
            'email' => strtolower($request->email),
            'password' => Hash::make($request->password),
        ]);
        $user->role = $request->role;
        $user->is_active = $request->has('is_active') ? $request->boolean('is_active') : true;
        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $user->load(['studentDetail', 'parentDetail']);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'user' => $user
            ]);
        }

        return redirect()->route('admin.users.index');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,'.$user->id,
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,student,parent,tutor',
            'is_active' => 'nullable|boolean',
        ]);

        if ($this->isSelfAccount($user) && $request->has('is_active') && ! $request->boolean('is_active')) {
            return redirect()->back()->withInput()->with('error', 'You cannot deactivate your own account.');
        }

        $user->fill([
            'name' => $request->name,
            'username' => strtolower($request->username),
            'email' => strtolower($request->email),
        ]);
        $user->role = $request->role;
        $user->is_active = $request->has('is_active') ? $request->boolean('is_active') : $user->isActive();
        $user->save();

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:8']);
            $user->forceFill([
                'password' => Hash::make($request->password),
            ])->save();
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy($user)
    {
        $targetUser = $user instanceof User ? $user : User::findOrFail($user);

        if ($this->isSelfAccount($targetUser)) {
            return $this->respondUserAction(request(), false, 'You cannot delete your own account.', 'admin.users.index', 422);
        }

        DB::transaction(function () use ($targetUser) {
            $this->softDeleteUserRecord($targetUser);
        });

        return $this->respondUserAction(request(), true, 'User soft-deleted successfully.', 'admin.users.index');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($this->isSelfAccount($user) && $user->isActive()) {
            return $this->respondUserAction($request, false, 'You cannot deactivate your own account.', null, 422);
        }

        $user->is_active = ! $user->isActive();
        $user->save();

        $statusLabel = $user->is_active ? 'activated' : 'deactivated';

        return $this->respondUserAction(
            $request,
            true,
            "User \"{$user->name}\" {$statusLabel} successfully.",
            null,
            200,
            ['is_active' => $user->is_active]
        );
    }

    public function restore(Request $request, $id)
    {
        $targetUser = User::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($targetUser) {
            $this->restoreUserRecord($targetUser);
        });

        return $this->respondUserAction($request, true, "User \"{$targetUser->name}\" restored successfully.");
    }

    public function bulkDestroy(Request $request)
    {
        return $this->executeBulkSoftDelete($request, null, 'admin.users.index', 'user', 'users');
    }

    public function bulkStatus(Request $request)
    {
        return $this->executeBulkStatusUpdate($request, null, 'admin.users.index', 'user', 'users');
    }

    public function bulkRestore(Request $request)
    {
        return $this->executeBulkRestore($request, null, 'admin.users.index', 'user', 'users');
    }
}
