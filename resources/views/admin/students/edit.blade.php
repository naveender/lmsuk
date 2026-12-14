@extends('layouts.app')
@section('content')
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">Edit Student: {{ $student->name }}</h1>
                    <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Home</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <a href="{{ route('admin.students.index') }}">Students</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>Edit</span>
                    </nav>
                </div>
                <p class="admin-page-subtitle">Update student information, class assignments, and parental relations</p>
            </div>
            <div>
                <a href="{{ route('admin.students.index') }}" class="btn btn-admin-secondary">
                    <i data-lucide="arrow-left" style="width: 17px; height: 17px;"></i>
                    <span>Back to Students</span>
                </a>
            </div>
        </div>
            <div class="content-body">
                <section id="basic-horizontal-layouts">
                    <div class="row match-height">
                        <div class="col-md-12 col-12">
                            <div class="card">
                                <div class="card-content">
                                    <div class="card-body">
                                        @if ($errors->any())
                                            <div class="alert alert-danger">
                                                <ul class="mb-0">
                                                    @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        <form class="form form-horizontal"
                                            action="{{ route('admin.students.update', $student->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="form-body">
                                                <div class="row">
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Fullname</label>
                                                                <input type="text" id="name" class="form-control"
                                                                    name="name" value="{{ old('name', $student->name) }}"
                                                                    placeholder="Enter Your Fullname" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Username</label>
                                                                <input type="text" id="username" class="form-control"
                                                                    name="username"
                                                                    value="{{ old('username', $student->username) }}"
                                                                    placeholder="Enter Username" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Parent</label>
                                                                <select class="form-control" name="parent_id" required>
                                                                    <option value="">--Select Parent--</option>
                                                                    @foreach ($parents as $parent)
                                                                        <option value="{{ $parent->id }}"
                                                                            {{ old('parent_id', $student->studentDetail->parent_id ?? '') == $parent->id ? 'selected' : '' }}>
                                                                            {{ $parent->name }} ({{ $parent->email }})
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Email</label>
                                                                <input type="email" id="email" class="form-control"
                                                                    name="email"
                                                                    value="{{ old('email', $student->email) }}"
                                                                    placeholder="Enter Your Email" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Date of Birth <small>(DOB - YYYY-MM-DD)</small></label>
                                                                <input type="text" class="form-control birthdate-picker"
                                                                    id="date_of_birth" name="date_of_birth"
                                                                    value="{{ old('date_of_birth', optional($student->studentDetail)->date_of_birth) }}"
                                                                    required placeholder="Date of Birth (DOB)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <label>Group Year</label>
                                                            <select class="form-control" name="group_year" id="student_group_year" required>
                                                                <option value="">--Select Group Year--</option>
                                                                @foreach ($yearGroups as $year)
                                                                    <option value="{{ $year->value }}"
                                                                        {{ old('group_year', optional($student->studentDetail)->group_year) == $year->value ? 'selected' : '' }}>
                                                                        {{ $year->title }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                             <label>Academic Year</label>
                                                             <select class="form-control" name="academic_year" id="student_academic_year" required>
                                                                 <option value="">--Select Academic Year--</option>
                                                                 @foreach ($academicYears as $year)
                                                                     <option value="{{ $year->id }}"
                                                                         {{ old('academic_year', optional($student->studentDetail)->academic_year) == $year->id ? 'selected' : '' }}>
                                                                         {{ $year->name }}
                                                                     </option>
                                                                 @endforeach
                                                             </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <label>Assign to Class</label>
                                                            <select class="form-control" name="class_id" id="class_id">
                                                                <option value="">-- No Class / Unassigned --</option>
                                                                @foreach ($classes as $class)
                                                                    @php
                                                                        $matchingAy = $academicYears->firstWhere('name', $class->academic_year);
                                                                        $ayId = $matchingAy ? $matchingAy->id : '';
                                                                    @endphp
                                                                    <option value="{{ $class->id }}"
                                                                        data-group-year="{{ $class->group_year }}"
                                                                        data-academic-year-id="{{ $ayId }}"
                                                                        data-academic-year-name="{{ $class->academic_year }}"
                                                                        {{ old('class_id', $student->classes->first()?->id) == $class->id ? 'selected' : '' }}>
                                                                        {{ $class->name }} ({{ $class->group_year }} &bull; {{ $class->academic_year }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @if ($student->classes->count() > 1)
                                                                <small class="text-info d-block mt-1">
                                                                    <i class="feather icon-info"></i> Currently in multiple classes: <strong>{{ $student->classes->pluck('name')->join(', ') }}</strong>. Selecting a class will update their primary class assignment.
                                                                </small>
                                                            @else
                                                                <small>Optionally assign or change this student's class.</small>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Region</label>
                                                                <input type="text" class="form-control" name="region"
                                                                    value="{{ old('region', optional($student->studentDetail)->region) }}"
                                                                    required
                                                                    placeholder="Geographic region or campus the student belongs to...">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Student Phone Number</label>
                                                                <input type="text" class="form-control"
                                                                    name="student_phone"
                                                                    value="{{ old('student_phone', optional($student->studentDetail)->student_phone) }}"
                                                                    placeholder="Direct contact number of the student, if available...(optional)">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <label>Gender</label>
                                                            <ul class="list-unstyled mb-0">
                                                                <li class="d-inline-block mr-2">
                                                                    <fieldset>
                                                                        <div class="vs-radio-con">
                                                                            <input type="radio" name="gender"
                                                                                {{ old('gender', optional($student->studentDetail)->gender) == 'male' ? 'checked' : '' }}
                                                                                value="male">
                                                                            <span class="vs-radio"><span
                                                                                    class="vs-radio--border"></span><span
                                                                                    class="vs-radio--circle"></span></span>
                                                                            Male
                                                                        </div>
                                                                    </fieldset>
                                                                </li>
                                                                <li class="d-inline-block mr-2">
                                                                    <fieldset>
                                                                        <div class="vs-radio-con">
                                                                            <input type="radio" name="gender"
                                                                                {{ old('gender', optional($student->studentDetail)->gender) == 'female' ? 'checked' : '' }}
                                                                                value="female">
                                                                            <span class="vs-radio"><span
                                                                                    class="vs-radio--border"></span><span
                                                                                    class="vs-radio--circle"></span></span>
                                                                            Female
                                                                        </div>
                                                                    </fieldset>
                                                                </li>
                                                                <li class="d-inline-block mr-2">
                                                                    <fieldset>
                                                                        <div class="vs-radio-con">
                                                                            <input type="radio" name="gender"
                                                                                {{ old('gender', optional($student->studentDetail)->gender) == 'other' ? 'checked' : '' }}
                                                                                value="other">
                                                                            <span class="vs-radio"><span
                                                                                    class="vs-radio--border"></span><span
                                                                                    class="vs-radio--circle"></span></span>
                                                                            Other
                                                                        </div>
                                                                    </fieldset>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <div class="controls">
                                                                <label>Password</label>
                                                                <input type="password" id="password"
                                                                    class="form-control" name="password"
                                                                    placeholder="Leave blank to keep current">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="form-group">
                                                            <label for="is_active">Account Status</label>
                                                            <select class="form-control" name="is_active" id="is_active">
                                                                <option value="1" {{ old('is_active', $student->isActive() ? '1' : '0') == '1' ? 'selected' : '' }}>Active (Can sign in)</option>
                                                                <option value="0" {{ old('is_active', $student->isActive() ? '1' : '0') == '0' ? 'selected' : '' }}>Inactive (Login blocked)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <button type="submit"
                                                            class="btn btn-primary mr-1 mb-1">Update</button>
                                                        <a href="{{ route('admin.students.index') }}"
                                                            class="btn btn-outline-warning mb-1">Cancel</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const groupYearSelect = document.getElementById('student_group_year');
            const academicYearSelect = document.getElementById('student_academic_year');
            const classSelect = document.getElementById('class_id');

            function filterClasses() {
                if (!classSelect || !groupYearSelect || !academicYearSelect) return;
                const selectedGy = groupYearSelect.value;
                const selectedAyId = academicYearSelect.value;

                if (!selectedGy && !selectedAyId) {
                    Array.from(classSelect.options).forEach(opt => {
                        opt.style.display = '';
                        opt.disabled = false;
                    });
                    return;
                }

                let matchCount = 0;
                Array.from(classSelect.options).forEach((opt, idx) => {
                    if (idx === 0) return;
                    const optGy = opt.getAttribute('data-group-year');
                    const optAyId = opt.getAttribute('data-academic-year-id');

                    let match = true;
                    if (selectedGy && optGy && optGy !== selectedGy) match = false;
                    if (selectedAyId && optAyId && optAyId !== selectedAyId) match = false;

                    if (match || opt.selected) {
                        opt.style.display = '';
                        opt.disabled = false;
                        if (match) matchCount++;
                    } else {
                        opt.style.display = 'none';
                        opt.disabled = true;
                    }
                });

                if (matchCount === 0) {
                    Array.from(classSelect.options).forEach(opt => {
                        opt.style.display = '';
                        opt.disabled = false;
                    });
                }
            }

            if (groupYearSelect) groupYearSelect.addEventListener('change', filterClasses);
            if (academicYearSelect) academicYearSelect.addEventListener('change', filterClasses);
            filterClasses();
        });
    </script>
@endsection
