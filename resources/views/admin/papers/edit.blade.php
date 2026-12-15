@extends('layouts.app')
@section('content')
    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">Edit Exam Paper: {{ $paper->title }}</h1>
                    <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Home</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <a href="{{ route('admin.papers.index') }}">Papers</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>Edit</span>
                    </nav>
                </div>
                <p class="admin-page-subtitle">Update paper configurations, duration, passing score, and associated questions</p>
            </div>
            <div class="page-actions d-flex flex-wrap align-items-center" style="gap: 10px;">
                <button type="button" class="btn btn-admin-add" onclick="if (window.triggerPaperFormPreview) { window.triggerPaperFormPreview(); }">
                    <i data-lucide="eye" style="width: 17px; height: 17px;"></i>
                    <span>Preview Complete Paper</span>
                </button>
                <a href="{{ route('admin.papers.index') }}" class="btn btn-admin-secondary">
                    <i data-lucide="arrow-left" style="width: 17px; height: 17px;"></i>
                    <span>Back to Papers</span>
                </a>
            </div>
        </div>

            <!-- Content Body -->
            <div class="content-body">
                @livewire('admin.paper-form', ['paper' => $paper])
            </div>
        </div>
    </div>
    <!-- END: Content-->
@endsection
