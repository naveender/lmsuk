<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUserLifecycle;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\StudentDetail;
use App\Models\ParentDetail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\YearGroup;
use App\Models\AcademicYear;
use App\Models\Classes;

class StudentController extends Controller
{
    use ManagesUserLifecycle;

    public function index(Request $request)
    {
        $query = $this->buildUserLifecycleQuery(
            'student',
            $request->input('status'),
            ['studentDetail.parent', 'classes']
        );

        if ($request->filled('search')) {
            $search = trim($request->search);
            $escapedSearch = \App\Support\SecurityHelper::escapeLike($search);
            $cleanId = preg_replace('/[^0-9]/', '', $search);
            $query->where(function($q) use ($escapedSearch, $cleanId) {
                $q->where('name', 'like', "%{$escapedSearch}%")
                  ->orWhere('email', 'like', "%{$escapedSearch}%")
                  ->orWhere('username', 'like', "%{$escapedSearch}%");
                if (!empty($cleanId)) {
                    $q->orWhere('id', (int)$cleanId);
                }
            });
        }

        if ($request->filled('year_group')) {
            $yearGroup = $request->year_group;
            $ygModel = YearGroup::where('value', $yearGroup)->orWhere('title', $yearGroup)->first();
            $possibleValues = [$yearGroup];
            if ($ygModel) {
                $possibleValues[] = $ygModel->value;
                $possibleValues[] = $ygModel->title;
            }
            $possibleValues = array_unique(array_filter($possibleValues));

            $query->whereHas('studentDetail', function($q) use ($possibleValues) {
                $q->whereIn('group_year', $possibleValues);
            });
        }

        if ($request->filled('class_id')) {
            $classId = $request->class_id;
            $query->whereHas('classes', function($q) use ($classId) {
                $q->where('classes.id', $classId);
            });
        }

        if ($request->filled('parent_status')) {
            if ($request->parent_status === 'linked') {
                $query->whereHas('studentDetail.parent');
            } elseif ($request->parent_status === 'unassigned') {
                $query->whereDoesntHave('studentDetail.parent');
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $totalStudents = User::where('role', 'student')->count();
        $trashedCount = User::onlyTrashed()->where('role', 'student')->count();
        $yearGroups = YearGroup::where('is_active', 1)->get();
        $classes = Classes::where('is_active', true)->orderBy('name')->get();
        $parents = User::where('role', 'parent')->with('parentDetail')->orderBy('name')->get();

        $students = $query->latest()->paginate(15);
        return view('admin.students.index', compact('students', 'totalStudents', 'trashedCount', 'yearGroups', 'classes', 'parents'));
    }

    public function create()
    {
        $parents = User::where('role', 'parent')->get();
        $yearGroups = YearGroup::where('is_active', 1)->get();
        $academicYears = AcademicYear::where('is_active', 1)->orderBy('name', 'desc')->get();
        $classes = Classes::where('is_active', true)->orderBy('name')->get();
        return view('admin.students.create', compact('parents', 'yearGroups', 'academicYears', 'classes'));
    }

    public function store(Request $request)
    {
        // Common student validation rules
        $rules = [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'date_of_birth' => 'required|date',
            'group_year' => 'required|string|max:255',
            'academic_year' => 'required|string|max:255',
            'class_id' => 'nullable|exists:classes,id',
            'region' => 'required|string|max:255',
            'student_phone' => 'nullable|string|max:255',
            'gender' => 'required|string|in:male,female,other',
            'is_active' => 'nullable|boolean',
            'parent_mode' => 'required|in:existing,new',
        ];

        // Conditional parent validation based on selected mode
        if ($request->parent_mode === 'existing') {
            $rules['parent_id'] = [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'parent')->whereNull('deleted_at')),
            ];
        } else {
            // Inline new parent fields
            $rules['parent_name'] = 'required|string|max:255';
            $rules['parent_username'] = 'required|string|max:255|unique:users,username';
            $rules['parent_email'] = 'required|string|email|max:255|unique:users,email';
            $rules['parent_password'] = 'required|string|min:8';
            $rules['parent_phone'] = 'required|string|max:255';
            $rules['parent_relation'] = 'required|string|max:255';
            $rules['parent_alternate_phone'] = 'nullable|string|max:255';
            $rules['parent_emergency_contact'] = 'nullable|string|max:255';
        }

        $request->validate($rules);

        DB::transaction(function () use ($request) {
            // Determine parent_id: either existing or create new parent inline
            if ($request->parent_mode === 'new') {
                $parentUser = new User([
                    'name' => $request->parent_name,
                    'username' => strtolower($request->parent_username),
                    'email' => strtolower($request->parent_email),
                    'password' => Hash::make($request->parent_password),
                ]);
                $parentUser->role = 'parent';
                $parentUser->is_active = true;
                $parentUser->save();

                $parentUser->parentDetail()->create([
                    'phone' => $request->parent_phone,
                    'relation' => $request->parent_relation,
                    'alternate_phone' => $request->parent_alternate_phone,
                    'emergency_contact' => $request->parent_emergency_contact,
                ]);

                $parentId = $parentUser->id;
            } else {
                $parentId = $request->parent_id;
            }

            // Create the student user
            $user = new User([
                'name' => $request->name,
                'username' => strtolower($request->username),
                'email' => strtolower($request->email),
                'password' => Hash::make($request->password),
            ]);
            $user->role = 'student';
            $user->is_active = $request->has('is_active') ? $request->boolean('is_active') : true;
            $user->save();

            $user->studentDetail()->create([
                'parent_id' => $parentId,
                'date_of_birth' => $request->date_of_birth,
                'group_year' => $request->group_year,
                'academic_year' => $request->academic_year,
                'region' => $request->region,
                'student_phone' => $request->student_phone,
                'gender' => $request->gender,
            ]);

            // Assign class if selected
            if ($request->filled('class_id')) {
                $user->classes()->sync([$request->class_id]);
            } elseif ($request->filled('class_ids') && is_array($request->class_ids)) {
                $user->classes()->sync(array_filter($request->class_ids));
            }
        });

        return redirect()->route('admin.students.index')->with('success', 'Student created successfully.');
    }

    public function show($student)
    {
        $studentUser = $student instanceof User ? $student : User::where('id', $student)->firstOrFail();

        if ($studentUser->role !== 'student') {
            abort(404);
        }

        $studentUser->load(['studentDetail.parent', 'studentDetail.academicYear', 'classes']);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'student' => $studentUser
            ]);
        }

        return redirect()->route('admin.students.index');
    }

    public function edit(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }
        $student->load('classes');
        $parents = User::where('role', 'parent')->get();
        $yearGroups = YearGroup::where('is_active', 1)->get();
        $academicYears = AcademicYear::where('is_active', 1)->orderBy('name', 'desc')->get();
        $classes = Classes::where('is_active', true)->orderBy('name')->get();
        return view('admin.students.edit', compact('student', 'parents', 'yearGroups', 'academicYears', 'classes'));
    }

    public function update(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,'.$student->id,
            'email' => 'required|string|email|max:255|unique:users,email,'.$student->id,
            'password' => 'nullable|string|min:8',
            'parent_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'parent')->whereNull('deleted_at')),
            ],
            'date_of_birth' => 'required|date',
            'group_year' => 'required|string|max:255',
            'academic_year' => 'required|string|max:255',
            'class_id' => 'nullable|exists:classes,id',
            'region' => 'required|string|max:255',
            'student_phone' => 'nullable|string|max:255',
            'gender' => 'required|string|in:male,female,other',
            'is_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $student) {
            $student->fill([
                'name' => $request->name,
                'username' => strtolower($request->username),
                'email' => strtolower($request->email),
            ]);
            $student->is_active = $request->has('is_active') ? $request->boolean('is_active') : $student->isActive();
            $student->save();

            if ($request->filled('password')) {
                $student->forceFill([
                    'password' => Hash::make($request->password),
                ])->save();
            }

            if ($student->studentDetail) {
                $student->studentDetail->update([
                    'parent_id' => $request->parent_id,
                    'date_of_birth' => $request->date_of_birth,
                    'group_year' => $request->group_year,
                    'academic_year' => $request->academic_year,
                    'region' => $request->region,
                    'student_phone' => $request->student_phone,
                    'gender' => $request->gender,
                ]);
            } else {
                $student->studentDetail()->create([
                    'parent_id' => $request->parent_id,
                    'date_of_birth' => $request->date_of_birth,
                    'group_year' => $request->group_year,
                    'academic_year' => $request->academic_year,
                    'region' => $request->region,
                    'student_phone' => $request->student_phone,
                    'gender' => $request->gender,
                ]);
            }

            // Sync or detach class
            if ($request->has('class_id')) {
                if ($request->filled('class_id')) {
                    $student->classes()->sync([$request->class_id]);
                } else {
                    $student->classes()->detach();
                }
            } elseif ($request->has('class_ids')) {
                $student->classes()->sync(array_filter((array) $request->class_ids));
            }
        });

        return redirect()->route('admin.students.index')->with('success', 'Student updated successfully.');
    }

    public function destroy($student)
    {
        $studentUser = $student instanceof User ? $student : User::where('id', $student)->firstOrFail();

        if ($studentUser->role !== 'student') {
            abort(404);
        }

        DB::transaction(function () use ($studentUser) {
            $this->softDeleteUserRecord($studentUser);
        });

        return $this->respondUserAction(request(), true, 'Student soft-deleted successfully.', 'admin.students.index');
    }

    public function toggleStatus(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $student->is_active = ! $student->isActive();
        $student->save();

        $statusLabel = $student->is_active ? 'activated' : 'deactivated';

        return $this->respondUserAction(
            $request,
            true,
            "Student \"{$student->name}\" {$statusLabel} successfully.",
            null,
            200,
            ['is_active' => $student->is_active]
        );
    }

    public function restore(Request $request, $id)
    {
        $studentUser = User::onlyTrashed()->where('role', 'student')->findOrFail($id);

        DB::transaction(function () use ($studentUser) {
            $this->restoreUserRecord($studentUser);
        });

        return $this->respondUserAction($request, true, "Student \"{$studentUser->name}\" restored successfully.");
    }

    public function assignParent(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $validated = $request->validate([
            'parent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'parent')->whereNull('deleted_at')),
            ],
        ]);

        $parent = User::with('parentDetail')
            ->where('role', 'parent')
            ->findOrFail($validated['parent_id']);

        if ($student->studentDetail) {
            $student->studentDetail->update(['parent_id' => $parent->id]);
        } else {
            $student->studentDetail()->create(['parent_id' => $parent->id]);
        }

        return $this->respondUserAction(
            $request,
            true,
            "Parent \"{$parent->name}\" assigned to \"{$student->name}\" successfully.",
            null,
            200,
            [
                'parent' => [
                    'id' => $parent->id,
                    'name' => $parent->name,
                    'email' => $parent->email,
                    'phone' => $parent->parentDetail?->phone ?? 'Not Available',
                    'relation' => $parent->parentDetail?->relation ?? 'Guardian',
                    'show_url' => route('admin.parents.show', $parent->id),
                ],
            ]
        );
    }

    public function bulkDestroy(Request $request)
    {
        return $this->executeBulkSoftDelete($request, 'student', 'admin.students.index', 'student', 'students');
    }

    public function bulkStatus(Request $request)
    {
        return $this->executeBulkStatusUpdate($request, 'student', 'admin.students.index', 'student', 'students');
    }

    public function bulkRestore(Request $request)
    {
        return $this->executeBulkRestore($request, 'student', 'admin.students.index', 'student', 'students');
    }
}
