@extends('layouts.app')

@section('title', 'Preview Paper: ' . $paper->title)

@push('styles')
    @livewireStyles
    @include('admin.papers.partials.preview-styles')
@endpush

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
                        <h1 class="admin-page-heading">Preview Paper: {{ $paper->title }}</h1>
                        <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                            <a href="{{ route('admin.dashboard') }}">Home</a>
                            <span class="breadcrumb-sep">&raquo;</span>
                            <a href="{{ route('admin.papers.index') }}">Papers</a>
                            <span class="breadcrumb-sep">&raquo;</span>
                            <span>Preview</span>
                        </nav>
                    </div>
                    <p class="admin-page-subtitle">Inspect complete paper layout, metadata, questions, answer keys, and print output</p>
                </div>
                <div class="page-actions d-flex flex-wrap align-items-center" style="gap: 10px;">
                    <a href="{{ route('admin.papers.edit', $paper->id) }}" class="btn btn-admin-add">
                        <i data-lucide="edit-3" style="width: 17px; height: 17px;"></i>
                        <span>Edit Paper</span>
                    </a>
                    <a href="{{ route('admin.papers.index') }}" class="btn btn-admin-secondary">
                        <i data-lucide="arrow-left" style="width: 17px; height: 17px;"></i>
                        <span>Back to Papers</span>
                    </a>
                </div>
            </div>

            <div class="content-body">
                @include('admin.papers.partials.complete-paper-preview', [
                    'paperPreview' => $paperPreview,
                    'previewQuestions' => $previewQuestions,
                    'isModal' => false,
                    'backUrl' => route('admin.papers.index'),
                    'editUrl' => route('admin.papers.edit', $paper->id),
                ])
            </div>
        </div>
    </div>
    <!-- END: Content-->
@endsection

@push('scripts')
    @livewireScripts
    @include('admin.papers.partials.preview-scripts')
@endpush
