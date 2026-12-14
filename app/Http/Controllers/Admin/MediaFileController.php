<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\Subject;
use App\Models\Classes;
use App\Models\YearGroup;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Week;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaFileController extends Controller
{
    public function index(Request $request)
    {
        $query = MediaFile::with(['subject', 'class', 'yearGroup']);

        // Search filter
        if ($request->filled('search')) {
            $search = \App\Support\SecurityHelper::escapeLike($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        // Type filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Disk filter
        if ($request->filled('disk')) {
            $query->where('storage_disk', $request->disk);
        }

        // Subject filter
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        // Class filter
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        $files = $query->orderBy('created_at', 'desc')->paginate(12);
        
        $subjects = Subject::orderBy('title')->get();
        $classes = Classes::orderBy('name')->get();

        return view('admin.media-files.index', compact('files', 'subjects', 'classes'));
    }

    public function create()
    {
        $maxUploadSize = setting('general.max_upload_size', '1024'); // in MB
        
        $subjects = Subject::orderBy('title')->get();
        $classes = Classes::orderBy('name')->get();
        $yearGroups = YearGroup::orderBy('title')->get();
        $academicYears = AcademicYear::orderBy('name')->get();
        $courses = Course::with(['weeks' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();

        return view('admin.media-files.create', compact(
            'maxUploadSize', 'subjects', 'classes', 'yearGroups', 'academicYears', 'courses'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:youtube,vimeo,video_url,google_drive,iframe',
            'path' => 'required|string',
            'description' => 'nullable|string',
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:classes,id',
            'year_group_id' => 'required|exists:year_groups,id',
            'academic_year' => 'required|string',
            'duration' => 'nullable|string',
            'thumbnail_path' => 'nullable|string|max:255',
            'publication_status' => 'required|in:draft,published',
            
            // Course Assignment
            'course_id' => 'nullable|exists:courses,id',
            'week_mode' => 'nullable|in:existing,new',
            'selected_week_id' => 'nullable|exists:weeks,id',
            'new_week_name' => 'nullable|string|max:255',
            'new_week_due_date' => 'nullable|date',
            'create_new_course' => 'nullable|boolean',
            'new_course_name' => 'nullable|string|max:255',
        ]);

        $safePath = $this->sanitizeMediaPath($request->type, $request->path);
        $safeThumbnailPath = $this->validateThumbnailPath($request->thumbnail_path);

        $media = MediaFile::create([
            'title' => $request->title,
            'description' => \App\Services\HtmlSanitizer::sanitizeRichText($request->description),
            'type' => $request->type,
            'path' => $safePath,
            'subject_id' => $request->subject_id,
            'class_id' => $request->class_id,
            'year_group_id' => $request->year_group_id,
            'academic_year' => $request->academic_year,
            'duration' => $request->duration,
            'thumbnail_path' => $safeThumbnailPath,
            'publication_status' => $request->publication_status,
            'status' => 'completed',
        ]);

        // Process course assignment
        $this->assignToCourse(
            $media,
            $request->course_id,
            $request->week_mode,
            $request->selected_week_id,
            $request->new_week_name,
            $request->new_week_due_date,
            $request->boolean('create_new_course'),
            $request->new_course_name
        );

        return redirect()->route('admin.media-files.index')->with('success', 'Media file linked successfully.');
    }

    public function edit(MediaFile $mediaFile)
    {
        $subjects = Subject::orderBy('title')->get();
        $classes = Classes::orderBy('name')->get();
        $yearGroups = YearGroup::orderBy('title')->get();
        $academicYears = AcademicYear::orderBy('name')->get();
        $courses = Course::with(['weeks' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();

        // Get currently assigned course details
        $assignedCourse = $mediaFile->courses()->first();
        $assignedCourseId = $assignedCourse ? $assignedCourse->id : '';
        $assignedWeekId = $assignedCourse ? $assignedCourse->pivot->week_id : '';
        
        $weeks = [];
        if ($assignedCourseId) {
            $weeks = Week::where('course_id', $assignedCourseId)->orderBy('name')->get();
        }

        return view('admin.media-files.edit', compact(
            'mediaFile', 'subjects', 'classes', 'yearGroups', 'academicYears', 'courses', 'weeks', 'assignedCourseId', 'assignedWeekId'
        ));
    }

    public function update(Request $request, MediaFile $mediaFile)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:youtube,vimeo,video_url,google_drive,iframe,video_file,s3,wasabi',
            'path' => 'nullable|string', // nullable if they don't upload a new video
            'description' => 'nullable|string',
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:classes,id',
            'year_group_id' => 'required|exists:year_groups,id',
            'academic_year' => 'required|string',
            'duration' => 'nullable|string',
            'thumbnail_path' => 'nullable|string|max:255',
            'publication_status' => 'required|in:draft,published',
            
            // Course Assignment
            'course_id' => 'nullable|exists:courses,id',
            'week_mode' => 'nullable|in:existing,new',
            'selected_week_id' => 'nullable|exists:weeks,id',
            'new_week_name' => 'nullable|string|max:255',
            'new_week_due_date' => 'nullable|date',
            'create_new_course' => 'nullable|boolean',
            'new_course_name' => 'nullable|string|max:255',
        ]);

        $data = [
            'title' => $request->title,
            'description' => \App\Services\HtmlSanitizer::sanitizeRichText($request->description),
            'subject_id' => $request->subject_id,
            'class_id' => $request->class_id,
            'year_group_id' => $request->year_group_id,
            'academic_year' => $request->academic_year,
            'duration' => $request->duration,
            'publication_status' => $request->publication_status,
        ];

        // Update path if provided (e.g. for linked files)
        if ($request->filled('path')) {
            $data['path'] = $this->sanitizeMediaPath($request->type, $request->path);
            $data['type'] = $request->type;
        }

        // Update thumbnail path if provided
        if ($request->filled('thumbnail_path')) {
            $safeThumbnailPath = $this->validateThumbnailPath($request->thumbnail_path);
            // Delete old thumbnail if exists and passes safety check
            if ($mediaFile->thumbnail_path && \App\Support\SecurityHelper::isSafeStoragePath($mediaFile->thumbnail_path, ['thumbnails/'])) {
                Storage::disk('public')->delete($mediaFile->thumbnail_path);
            }
            $data['thumbnail_path'] = $safeThumbnailPath;
        }

        $mediaFile->update($data);

        // Process Course assignment updates
        $mediaFile->courses()->detach(); // detach old ones first
        
        $this->assignToCourse(
            $mediaFile,
            $request->course_id,
            $request->week_mode,
            $request->selected_week_id,
            $request->new_week_name,
            $request->new_week_due_date,
            $request->boolean('create_new_course'),
            $request->new_course_name
        );

        return redirect()->route('admin.media-files.index')->with('success', 'Media file updated successfully.');
    }

    /**
     * Upload custom video thumbnail.
     */
    public function uploadThumbnail(Request $request)
    {
        $request->validate([
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filename = 'thumb_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('thumbnails', $filename, 'public');

            return response()->json([
                'success' => true,
                'thumbnail_path' => $path,
                'url' => Storage::disk('public')->url($path),
            ]);
        }

        return response()->json(['success' => false, 'error' => 'No file received.'], 400);
    }

    /**
     * Get status of chunked upload. Checks which chunks are already uploaded.
     */
    public function uploadStatus(Request $request)
    {
        $uploadId = (string) $request->query('upload_id', '');
        if (! preg_match('/^[a-zA-Z0-9_-]{4,64}$/', $uploadId)) {
            return response()->json(['error' => 'Invalid upload_id format'], 422);
        }

        $chunkDir = storage_path("app/chunks/{$uploadId}");
        $completedChunks = [];

        if (File::exists($chunkDir)) {
            $files = File::files($chunkDir);
            foreach ($files as $file) {
                $filename = $file->getFilename();
                if (preg_match('/^chunk_(\d+)$/', $filename, $matches)) {
                    $completedChunks[] = (int)$matches[1];
                }
            }
        }

        return response()->json([
            'upload_id' => $uploadId,
            'completed_chunks' => $completedChunks,
        ]);
    }

    /**
     * Process chunked uploads.
     */
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'chunk_index' => 'required|integer|min:0|max:10000',
            'total_chunks' => 'required|integer|min:1|max:10000',
            'filename' => 'required|string|max:255',
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{4,64}$/'],
            'storage_target' => 'required|in:local,s3,wasabi',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'media_file_id' => 'nullable|integer|exists:media_files,id',
            
            // Metadata
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:classes,id',
            'year_group_id' => 'required|exists:year_groups,id',
            'academic_year' => 'required|string',
            'duration' => 'nullable|string',
            'thumbnail_path' => 'nullable|string|max:255',
            'publication_status' => 'required|in:draft,published',
        ]);

        $uploadId = $request->upload_id;
        $chunkIndex = (int) $request->chunk_index;
        $totalChunks = (int) $request->total_chunks;
        if ($chunkIndex >= $totalChunks) {
            return response()->json(['error' => 'Invalid chunk_index for total_chunks.'], 422);
        }

        $filename = $request->filename;
        $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        if (! in_array($ext, ['mp4', 'webm', 'mov', 'avi', 'mkv', 'm4v'], true)) {
            return response()->json(['error' => 'Unsupported video file extension.'], 422);
        }

        $file = $request->file('file');
        $headerBytes = @file_get_contents($file->getRealPath(), false, null, 0, 8192);
        if (is_string($headerBytes) && \App\Support\SecurityHelper::containsDangerousPayload($headerBytes)) {
            return response()->json(['error' => 'Uploaded file contains disallowed content.'], 422);
        }

        $safeThumbnailPath = $this->validateThumbnailPath($request->thumbnail_path);
        $storageTarget = $request->storage_target;

        $chunkDir = storage_path("app/chunks/{$uploadId}");

        // Create chunks directory if not exists
        if (!File::exists($chunkDir)) {
            File::makeDirectory($chunkDir, 0755, true);
        }

        // Store chunk
        $file->move($chunkDir, "chunk_{$chunkIndex}");

        // Verify if all chunks are uploaded
        $chunksUploaded = count(File::files($chunkDir));

        if ($chunksUploaded === $totalChunks) {
            // All chunks received. Let's merge them using strictly validated video extension
            $baseSlug = Str::slug(pathinfo($filename, PATHINFO_FILENAME)) ?: 'video';
            $safeName = $baseSlug . '-' . time() . '.' . $ext;
            
            // Create local videos folder in public disk path
            $videosDir = storage_path("app/public/videos");
            if (!File::exists($videosDir)) {
                File::makeDirectory($videosDir, 0755, true);
            }

            $outputPath = "{$videosDir}/{$safeName}";
            $out = fopen($outputPath, "wb");

            if ($out) {
                for ($i = 0; $i < $totalChunks; $i++) {
                    $chunkPath = "{$chunkDir}/chunk_{$i}";
                    $in = fopen($chunkPath, "rb");
                    if ($in) {
                        while ($buff = fread($in, 4096)) {
                            fwrite($out, $buff);
                        }
                        fclose($in);
                    }
                    // Delete chunk file immediately after reading
                    File::delete($chunkPath);
                }
                fclose($out);
            }

            // Clean up temporary chunks folder
            File::deleteDirectory($chunkDir);

            // Determine final path & move file if target is cloud storage
            $finalPath = "videos/{$safeName}";
            $mimeType = File::mimeType($outputPath);
            $fileSize = File::size($outputPath);

            if ($storageTarget === 's3' || $storageTarget === 'wasabi') {
                try {
                    // Upload to S3/Wasabi
                    $cloudDisk = Storage::disk($storageTarget);
                    
                    // Put file onto S3/Wasabi bucket
                    $cloudDisk->putFileAs('videos', new \Illuminate\Http\File($outputPath), $safeName, 'public');
                    
                    // Delete local file since it's hosted in the cloud now
                    File::delete($outputPath);
                    
                } catch (\Exception $e) {
                    // If cloud upload fails, fallback to local storage
                    logger()->error("Cloud upload to {$storageTarget} failed: " . $e->getMessage() . ". Falling back to local storage.");
                    $storageTarget = 'public';
                }
            } else {
                $storageTarget = 'public';
            }

            if ($request->filled('media_file_id')) {
                $media = MediaFile::findOrFail($request->media_file_id);
                
                // Delete previous file from storage
                if ($media->path && in_array($media->type, ['video_file', 's3', 'wasabi'])) {
                    $oldDisk = $media->storage_disk ?: 'public';
                    try {
                        if (Storage::disk($oldDisk)->exists($media->path)) {
                            Storage::disk($oldDisk)->delete($media->path);
                        }
                    } catch (\Exception $e) {
                        logger()->error("Failed to delete previous video file: " . $e->getMessage());
                    }
                }

                // Update dynamic parameters
                $media->update([
                    'title' => $request->title,
                    'description' => \App\Services\HtmlSanitizer::sanitizeRichText($request->description),
                    'type' => $request->storage_target === 'local' ? 'video_file' : $request->storage_target,
                    'path' => $finalPath,
                    'storage_disk' => $storageTarget,
                    'original_name' => $filename,
                    'file_size' => $fileSize,
                    'mime_type' => $mimeType,
                    'status' => 'completed',
                    'upload_id' => $uploadId,
                    'subject_id' => $request->subject_id,
                    'class_id' => $request->class_id,
                    'year_group_id' => $request->year_group_id,
                    'academic_year' => $request->academic_year,
                    'duration' => $request->duration,
                    'thumbnail_path' => $safeThumbnailPath ?: $media->thumbnail_path,
                    'publication_status' => $request->publication_status,
                ]);
            } else {
                // Create db record
                $media = MediaFile::create([
                    'title' => $request->title,
                    'description' => \App\Services\HtmlSanitizer::sanitizeRichText($request->description),
                    'type' => $request->storage_target === 'local' ? 'video_file' : $request->storage_target,
                    'path' => $finalPath,
                    'storage_disk' => $storageTarget,
                    'original_name' => $filename,
                    'file_size' => $fileSize,
                    'mime_type' => $mimeType,
                    'status' => 'completed',
                    'upload_id' => $uploadId,
                    
                    // Metadata
                    'subject_id' => $request->subject_id,
                    'class_id' => $request->class_id,
                    'year_group_id' => $request->year_group_id,
                    'academic_year' => $request->academic_year,
                    'duration' => $request->duration,
                    'thumbnail_path' => $safeThumbnailPath,
                    'publication_status' => $request->publication_status,
                ]);
            }

            // Assign course if existing course or new course creation is requested
            if ($request->filled('course_id') || $request->boolean('create_new_course')) {
                $this->assignToCourse(
                    $media,
                    $request->course_id,
                    $request->week_mode,
                    $request->selected_week_id,
                    $request->new_week_name,
                    $request->new_week_due_date,
                    $request->boolean('create_new_course'),
                    $request->new_course_name
                );
            }

            return response()->json([
                'success' => true,
                'status' => 'completed',
                'media_id' => $media->id,
                'url' => $media->url,
            ]);
        }

        // Return progress response
        return response()->json([
            'success' => true,
            'status' => 'uploading',
            'chunk_index' => $chunkIndex,
            'progress' => round(($chunksUploaded / $totalChunks) * 100, 2),
        ]);
    }

    public function destroy(MediaFile $mediaFile, Request $request)
    {
        try {
            // Delete actual file if stored locally or in cloud
            if ($mediaFile->path && in_array($mediaFile->type, ['video_file', 's3', 'wasabi'])) {
                $disk = $mediaFile->storage_disk ?: 'public';
                if (Storage::disk($disk)->exists($mediaFile->path)) {
                    Storage::disk($disk)->delete($mediaFile->path);
                }
            }
            
            // Delete thumbnail if exists and passes safety check
            if ($mediaFile->thumbnail_path && \App\Support\SecurityHelper::isSafeStoragePath($mediaFile->thumbnail_path, ['thumbnails/'])) {
                Storage::disk('public')->delete($mediaFile->thumbnail_path);
            }

            $mediaFile->courses()->detach();
            $mediaFile->delete();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Media file deleted successfully.'
                ]);
            }

            return redirect()->route('admin.media-files.index')->with('success', 'Media file deleted successfully.');
        } catch (\Exception $e) {
            logger()->error('Failed to delete physical media file: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred while deleting the media file.'
                ], 500);
            }
            return redirect()->route('admin.media-files.index')->with('error', 'An error occurred while deleting the media file.');
        }
    }

    /**
     * Validate a submitted thumbnail storage path belongs under thumbnails/ with an allowed image extension.
     */
    private function validateThumbnailPath(?string $thumbnailPath): ?string
    {
        if ($thumbnailPath === null || trim($thumbnailPath) === '') {
            return null;
        }

        $trimmed = trim($thumbnailPath);
        $ext = strtolower((string) pathinfo($trimmed, PATHINFO_EXTENSION));
        if (
            ! \App\Support\SecurityHelper::isSafeStoragePath($trimmed, ['thumbnails/']) ||
            ! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'thumbnail_path' => ['Invalid thumbnail storage path.'],
            ]);
        }

        return $trimmed;
    }

    /**
     * Validate and sanitize submitted external media or embed path based on media type.
     */
    private function sanitizeMediaPath(string $type, ?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);
        if ($type === 'iframe') {
            $cleanIframe = \App\Services\HtmlSanitizer::sanitizeIframeEmbed($trimmed);
            if ($cleanIframe === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'path' => ['The embed code must contain a valid HTTPS iframe from an allowed video host.'],
                ]);
            }

            return $cleanIframe;
        }

        if ($type === 'video_url' && ! \App\Services\HtmlSanitizer::isSafeExternalUrl($trimmed, ['http', 'https'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'path' => ['Please provide a valid HTTP or HTTPS video URL.'],
            ]);
        }

        if (in_array($type, ['youtube', 'vimeo', 'google_drive'], true) && preg_match('/(<\s*script|javascript:|data:|vbscript:|on\w+\s*=)/i', $trimmed)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'path' => ['The media path contains invalid characters.'],
            ]);
        }

        return $trimmed;
    }

    /**
     * Handle Course Assignment Week-Pivot linkage.
     */
    private function assignToCourse(MediaFile $mediaFile, $courseId, $weekMode, $selectedWeekId, $newWeekName, $newWeekDueDate, $createNewCourse, $newCourseName)
    {
        $courseIdToAssign = null;
        if ($createNewCourse && !empty($newCourseName)) {
            $newCourse = Course::create([
                'name' => $newCourseName,
                'is_active' => true,
            ]);
            $courseIdToAssign = $newCourse->id;
        } elseif ($courseId) {
            $courseIdToAssign = $courseId;
        }

        if ($courseIdToAssign) {
            $weekId = null;
            $weekName = '';
            if ($weekMode === 'existing' && $selectedWeekId) {
                $weekId = $selectedWeekId;
                $weekModel = Week::find($weekId);
                $weekName = $weekModel ? $weekModel->name : '';
            } elseif ($weekMode === 'new' && !empty($newWeekName)) {
                $weekModel = Week::create([
                    'course_id' => $courseIdToAssign,
                    'name' => $newWeekName,
                    'due_date' => $newWeekDueDate ?: null,
                ]);
                $weekId = $weekModel->id;
                $weekName = $weekModel->name;
            }

            if ($weekId) {
                $weekNumber = 1;
                if (preg_match('/(\d+)/', $weekName, $matches)) {
                    $weekNumber = (int) $matches[1];
                }

                $mediaFile->courses()->syncWithoutDetaching([
                    $courseIdToAssign => [
                        'week' => $weekNumber,
                        'week_id' => $weekId
                    ]
                ]);

                $mediaFile->courses()->updateExistingPivot($courseIdToAssign, [
                    'week' => $weekNumber,
                    'week_id' => $weekId
                ]);
            }
        }
    }

    /**
     * Retrieve the list of student watch progress logs for a specific media file.
     */
    public function watchProgress(MediaFile $mediaFile)
    {
        $progressLogs = \App\Models\StudentVideoProgress::with(['user.classes'])
            ->where('media_file_id', $mediaFile->id)
            ->get();

        $data = $progressLogs->map(function ($log) {
            $student = $log->user;
            $classes = $student ? $student->classes->pluck('name')->join(', ') : 'N/A';
            
            return [
                'student_name' => $student ? $student->name : 'Unknown Student',
                'student_username' => $student ? $student->username : 'Unknown',
                'classes' => $classes,
                'watch_time_raw' => $log->watch_time,
                'watch_time_formatted' => $this->formatSeconds($log->watch_time),
                'last_position_formatted' => $this->formatSeconds($log->last_position),
                'is_completed' => (bool) $log->is_completed,
                'last_updated' => $log->updated_at->format('M d, Y h:i A'),
            ];
        });

        return response()->json([
            'success' => true,
            'title' => $mediaFile->title,
            'duration' => $mediaFile->duration ?: 'N/A',
            'progress' => $data
        ]);
    }

    /**
     * Helper to format seconds to MM:SS or HH:MM:SS format.
     */
    private function formatSeconds($seconds)
    {
        if ($seconds <= 0) return '00:00';
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds / 60) % 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
        }
        return sprintf('%02d:%02d', $minutes, $secs);
    }

    /**
     * Display media file details.
     */
    public function show(MediaFile $media_file, Request $request)
    {
        $media_file->load(['subject', 'class', 'yearGroup', 'courses']);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'media_file' => $media_file,
                'subject_name' => $media_file->subject->title ?? '—',
                'class_name' => $media_file->class->name ?? '—',
                'year_group_name' => $media_file->yearGroup->title ?? '—',
                'file_url' => $media_file->file_url,
                'thumbnail_url' => $media_file->thumbnail_url,
            ]);
        }
        return redirect()->route('admin.media-files.edit', $media_file->id);
    }
}
