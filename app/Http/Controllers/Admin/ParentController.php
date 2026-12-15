<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUserLifecycle;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ParentDetail;
use App\Models\StudentDetail;
use App\Models\AcademicYear;
use App\Models\YearGroup;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ParentController extends Controller
{
    use ManagesUserLifecycle;

    public function index(Request $request)
    {
        $query = $this->buildUserLifecycleQuery(
            'parent',
            $request->input('status'),
            ['parentDetail', 'children.user']
        );

        if ($request->filled('search')) {
            $search = \App\Support\SecurityHelper::escapeLike($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('parentDetail', function($q) use ($search) {
                      $q->where('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $trashedCount = User::onlyTrashed()->where('role', 'parent')->count();
        $parents = $query->latest()->paginate(20);
        return view('admin.parents.index', compact('parents', 'trashedCount'));
    }

    public function create()
    {
        return view('admin.parents.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'required|string|max:255',
            'relation' => 'required|string|max:255',
            'alternate_phone' => 'nullable|string|max:255',
            'emergency_contact' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request) {
            $user = new User([
                'name' => $request->name,
                'username' => strtolower($request->username),
                'email' => strtolower($request->email),
                'password' => Hash::make($request->password),
            ]);
            $user->role = 'parent';
            $user->is_active = $request->has('is_active') ? $request->boolean('is_active') : true;
            $user->save();

            $user->parentDetail()->create([
                'phone' => $request->phone,
                'relation' => $request->relation,
                'alternate_phone' => $request->alternate_phone,
                'emergency_contact' => $request->emergency_contact,
                'address' => $request->address,
            ]);
        });

        return redirect()->route('admin.parents.index')->with('success', 'Parent created successfully.');
    }

    /**
     * Display the parent profile with all linked children (family hierarchy view).
     */
    public function show(User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        $parent->load([
            'parentDetail',
            'children.user.classes',
            'children.academicYear',
        ]);

        // Get students that are not yet assigned to any parent (for linking)
        $unassignedStudents = User::where('role', 'student')
            ->with('studentDetail')
            ->whereHas('studentDetail', function ($q) {
                $q->whereNull('parent_id');
            })
            ->orderBy('name')
            ->get();

        $academicYears = AcademicYear::pluck('name', 'id')->toArray();
        $yearGroups = YearGroup::all();

        return view('admin.parents.show', compact('parent', 'unassignedStudents', 'academicYears', 'yearGroups'));
    }

    public function edit(User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        $parent->load(['parentDetail', 'children.user']);

        return view('admin.parents.edit', compact('parent'));
    }

    public function update(Request $request, User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,'.$parent->id,
            'email' => 'required|string|email|max:255|unique:users,email,'.$parent->id,
            'phone' => 'required|string|max:255',
            'relation' => 'required|string|max:255',
            'alternate_phone' => 'nullable|string|max:255',
            'emergency_contact' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'password' => 'nullable|string|min:8',
            'is_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $parent) {
            $parent->fill([
                'name' => $request->name,
                'username' => strtolower($request->username),
                'email' => strtolower($request->email),
            ]);
            $parent->is_active = $request->has('is_active') ? $request->boolean('is_active') : $parent->isActive();
            $parent->save();

            if ($request->filled('password')) {
                $parent->forceFill([
                    'password' => Hash::make($request->password),
                ])->save();
            }

            if ($parent->parentDetail) {
                $parent->parentDetail->update([
                    'phone' => $request->phone,
                    'relation' => $request->relation,
                    'alternate_phone' => $request->alternate_phone,
                    'emergency_contact' => $request->emergency_contact,
                    'address' => $request->address,
                ]);
            } else {
                $parent->parentDetail()->create([
                    'phone' => $request->phone,
                    'relation' => $request->relation,
                    'alternate_phone' => $request->alternate_phone,
                    'emergency_contact' => $request->emergency_contact,
                    'address' => $request->address,
                ]);
            }
        });

        return redirect()->route('admin.parents.index')->with('success', 'Parent updated successfully.');
    }

    /**
     * Unlink a student from this parent (set parent_id to null).
     */
    public function unlinkStudent(User $parent, User $student)
    {
        if ($parent->role !== 'parent' || $student->role !== 'student') {
            abort(404);
        }

        if ($student->studentDetail && $student->studentDetail->parent_id == $parent->id) {
            $student->studentDetail->update(['parent_id' => null]);
        }

        return redirect()->back()->with('success', 'Student "' . $student->name . '" has been unlinked from this parent.');
    }

    /**
     * Link an existing student to this parent.
     */
    public function linkStudent(Request $request, User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        $request->validate([
            'student_id' => 'required|exists:users,id',
        ]);

        $student = User::findOrFail($request->student_id);

        if ($student->role !== 'student') {
            return redirect()->back()->with('error', 'Selected user is not a student.');
        }

        if ($student->studentDetail) {
            $student->studentDetail->update(['parent_id' => $parent->id]);
        }

        return redirect()->back()->with('success', 'Student "' . $student->name . '" has been linked to this parent.');
    }

    public function destroy(User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        DB::transaction(function () use ($parent) {
            // Unlink all children before soft-deleting
            StudentDetail::where('parent_id', $parent->id)->update(['parent_id' => null]);
            $this->softDeleteUserRecord($parent);
        });

        return $this->respondUserAction(request(), true, 'Parent soft-deleted successfully.', 'admin.parents.index');
    }

    public function toggleStatus(Request $request, User $parent)
    {
        if ($parent->role !== 'parent') {
            abort(404);
        }

        $parent->is_active = ! $parent->isActive();
        $parent->save();

        $statusLabel = $parent->is_active ? 'activated' : 'deactivated';

        return $this->respondUserAction(
            $request,
            true,
            "Parent \"{$parent->name}\" {$statusLabel} successfully.",
            null,
            200,
            ['is_active' => $parent->is_active]
        );
    }

    public function restore(Request $request, $id)
    {
        $parent = User::onlyTrashed()->where('role', 'parent')->findOrFail($id);

        DB::transaction(function () use ($parent) {
            $this->restoreUserRecord($parent);
        });

        return $this->respondUserAction($request, true, "Parent \"{$parent->name}\" restored successfully.");
    }

    public function bulkDestroy(Request $request)
    {
        return $this->executeBulkSoftDelete(
            $request,
            'parent',
            'admin.parents.index',
            'parent',
            'parents',
            fn (User $parent) => StudentDetail::where('parent_id', $parent->id)->update(['parent_id' => null])
        );
    }

    public function bulkStatus(Request $request)
    {
        return $this->executeBulkStatusUpdate($request, 'parent', 'admin.parents.index', 'parent', 'parents');
    }

    public function bulkRestore(Request $request)
    {
        return $this->executeBulkRestore($request, 'parent', 'admin.parents.index', 'parent', 'parents');
    }
}
