<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Subject;
use App\Models\Classes;
use App\Models\YearGroup;
use App\Models\AcademicYear;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class HomeworkController extends Controller
{
    /**
     * Display a listing of homeworks with filtering & statistics.
     */
    public function index(Request $request)
    {
        $query = Homework::with(['subject', 'topic', 'subtopic', 'class', 'yearGroup', 'user', 'courses']);

        if ($request->filled('search')) {
            $escapedSearch = \App\Support\SecurityHelper::escapeLike($request->search);
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('title', 'like', '%' . $escapedSearch . '%')
                  ->orWhere('description', 'like', '%' . $escapedSearch . '%');
            });
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('year_group_id')) {
            $query->where('year_group_id', $request->year_group_id);
        }

        if ($request->filled('academic_year')) {
            $query->where('academic_year', $request->academic_year);
        }

        if ($request->filled('course_id')) {
            $query->whereHas('courses', function ($q) use ($request) {
                $q->where('courses.id', $request->course_id);
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $homeworks = $query->latest()->paginate(10)->withQueryString();

        // Stats
        $totalHomeworks = Homework::count();
        $activeCount = Homework::where('is_active', true)->count();
        $inactiveCount = Homework::where('is_active', false)->count();
        $filesCount = Homework::whereNotNull('file_path')->where('file_path', '!=', '')->count();
        $coursesLinkedCount = DB::table('course_homework')->distinct('homework_id')->count('homework_id');

        // Lists for filters
        $subjects = Subject::where('is_active', true)->orderBy('title')->get();
        $classes = Classes::where('is_active', true)->orderBy('name')->get();
        $yearGroups = YearGroup::where('is_active', true)->orderBy('title')->get();
        $academicYears = AcademicYear::where('is_active', true)->orderBy('name', 'desc')->get();
        $courses = Course::where('is_active', true)->orderBy('name')->get();

        return view('admin.homeworks.index', compact(
            'homeworks',
            'totalHomeworks',
            'activeCount',
            'inactiveCount',
            'filesCount',
            'coursesLinkedCount',
            'subjects',
            'classes',
            'yearGroups',
            'academicYears',
            'courses'
        ));
    }

    /**
     * Show the form for creating a new homework.
     */
    public function create()
    {
        return view('admin.homeworks.create');
    }

    /**
     * Show the form for editing the specified homework.
     */
    public function edit(Homework $homework)
    {
        return view('admin.homeworks.edit', compact('homework'));
    }

    /**
     * Display the specified homework details.
     */
    public function show(Homework $homework, Request $request)
    {
        $homework->load(['subject', 'topic', 'subtopic', 'class', 'yearGroup', 'user', 'courses']);
        if ($request->ajax() || $request->wantsJson()) {
            $fileMeta = $this->resolveHomeworkFile($homework);

            return response()->json([
                'success' => true,
                'homework' => $homework,
                'subject_name' => $homework->subject->title ?? '—',
                'topic_name' => $homework->topic->name ?? '—',
                'class_name' => $homework->class->name ?? '—',
                'year_group_name' => $homework->yearGroup->title ?? '—',
                'creator_name' => $homework->user->name ?? 'Admin',
                'file_exists' => $fileMeta !== null,
                'file_extension' => $fileMeta['extension'] ?? strtolower((string) ($homework->file_type ?: pathinfo((string) $homework->file_name, PATHINFO_EXTENSION))),
                'formatted_file_size' => $homework->formatted_file_size,
                'view_file_url' => route('admin.homeworks.view-file', $homework->id),
                'preview_url' => route('admin.homeworks.preview', $homework->id),
                'download_url' => route('admin.homeworks.download', $homework->id),
            ]);
        }
        return redirect()->route('admin.homeworks.edit', $homework->id);
    }

    /**
     * Delete the homework assignment and its uploaded files.
     */
    public function destroy(Homework $homework, Request $request)
    {
        try {
            if ($homework->file_path && Storage::disk('public')->exists($homework->file_path)) {
                Storage::disk('public')->delete($homework->file_path);
            }

            $homework->courses()->detach();
            $homework->delete();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Homework deleted successfully.'
                ]);
            }

            return redirect()->route('admin.homeworks.index')->with('success', 'Homework deleted successfully.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to delete homework', ['error' => $e->getMessage()]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred while deleting the homework.'
                ], 500);
            }
            return redirect()->route('admin.homeworks.index')->with('error', 'An error occurred while deleting the homework.');
        }
    }

    /**
     * Toggle homework active/inactive status.
     */
    public function toggleStatus(Homework $homework)
    {
        $homework->is_active = !$homework->is_active;
        $homework->save();

        $statusStr = $homework->is_active ? 'activated and is now visible to eligible students' : 'deactivated and hidden from students';
        return redirect()->back()->with('success', "Homework \"{$homework->title}\" has been {$statusStr}.");
    }

    /**
     * Stream the uploaded homework file inline for browser viewing.
     */
    public function viewFile(Homework $homework)
    {
        $file = $this->resolveHomeworkFile($homework);
        if (! $file) {
            return redirect()->back()->with('error', 'The requested file does not exist or has been deleted.');
        }

        $disposition = in_array($file['extension'], ['pdf', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'inline' : 'attachment';

        return Storage::disk('public')->response(
            $homework->file_path,
            $file['fileName'],
            [
                'Content-Type' => $file['mimeType'],
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposition
        );
    }

    /**
     * Return structured file preview metadata / content for the inline preview modal.
     */
    public function preview(Homework $homework)
    {
        $file = $this->resolveHomeworkFile($homework);
        if (! $file) {
            return response()->json([
                'success' => false,
                'message' => 'The uploaded file could not be found in storage.',
            ], 404);
        }

        $ext = $file['extension'];
        $previewMode = 'unsupported';
        $contentText = null;
        $contentHtml = null;
        $fallbackMessage = null;

        if ($ext === 'pdf') {
            $previewMode = 'pdf';
        } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
            $previewMode = 'image';
        } elseif (in_array($ext, ['txt', 'csv', 'md', 'log'], true)) {
            $previewMode = 'text';
            $rawText = Storage::disk('public')->get($homework->file_path);
            if ($rawText !== null && strlen($rawText) > 262144) {
                $rawText = substr($rawText, 0, 262144);
            }
            $contentText = $rawText !== null
                ? mb_convert_encoding($rawText, 'UTF-8', 'UTF-8, ISO-8859-1, WINDOWS-1252')
                : '';
        } elseif ($ext === 'docx') {
            $extracted = $this->extractDocxHtml($homework->file_path, $file['fullPath']);
            if ($extracted !== null) {
                $previewMode = 'docx';
                $contentHtml = $extracted;
            } else {
                $fallbackMessage = 'This DOCX document could not be parsed for inline preview. You can still download it.';
            }
        } else {
            $fallbackMessage = 'Browser inline preview is not available for .' . strtoupper($ext) . ' files. Download the file to view it locally.';
        }

        return response()->json([
            'success' => true,
            'file_name' => $file['fileName'],
            'file_type' => strtoupper($ext ?: 'FILE'),
            'extension' => $ext,
            'file_size' => $homework->formatted_file_size ?? $homework->file_size,
            'preview_mode' => $previewMode,
            'view_url' => route('admin.homeworks.view-file', $homework->id),
            'download_url' => route('admin.homeworks.download', $homework->id),
            'content_text' => $contentText,
            'content_html' => $contentHtml,
            'fallback_message' => $fallbackMessage,
        ]);
    }

    /**
     * Download the homework attached file.
     */
    public function download(Homework $homework)
    {
        $file = $this->resolveHomeworkFile($homework);
        if (! $file) {
            return redirect()->back()->with('error', 'The requested file does not exist or has been deleted.');
        }

        return Storage::disk('public')->download($homework->file_path, $file['fileName']);
    }

    private function resolveHomeworkFile(Homework $homework): ?array
    {
        if (! $homework->file_path || ! \App\Support\SecurityHelper::isSafeStoragePath($homework->file_path) || ! Storage::disk('public')->exists($homework->file_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $fullPath = method_exists($disk, 'path') ? $disk->path($homework->file_path) : null;
        $fileName = $homework->file_name ?: basename($homework->file_path);
        $ext = strtolower($homework->file_type ?: pathinfo($fileName, PATHINFO_EXTENSION));

        $mimeMap = [
            'pdf' => 'application/pdf',
            'txt' => 'text/plain; charset=utf-8',
            'csv' => 'text/csv; charset=utf-8',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];

        $mimeType = $mimeMap[$ext] ?? ($disk->mimeType($homework->file_path) ?: 'application/octet-stream');

        return [
            'fullPath' => $fullPath,
            'fileName' => $fileName,
            'extension' => $ext,
            'mimeType' => $mimeType,
        ];
    }

    /**
     * Extract paragraphs and tables from a DOCX package into escaped HTML without external dependencies.
     */
    private function extractDocxHtml(string $storagePath, ?string $localPath = null): ?string
    {
        if (! class_exists(\ZipArchive::class) || ! class_exists(\DOMDocument::class)) {
            return null;
        }

        $zipPath = ($localPath && @is_readable($localPath)) ? $localPath : null;
        $tempPath = null;

        if ($zipPath === null) {
            $bytes = Storage::disk('public')->get($storagePath);
            if ($bytes === null) {
                return null;
            }
            $tempPath = tempnam(sys_get_temp_dir(), 'hw_docx_');
            if ($tempPath === false || file_put_contents($tempPath, $bytes) === false) {
                return null;
            }
            $zipPath = $tempPath;
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath) !== true) {
                return null;
            }

            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();
        } finally {
            if ($tempPath !== null && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        if ($xmlContent === false) {
            return null;
        }

        $previousErrorSetting = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        if (! $loaded) {
            return null;
        }

        $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', $wNs);

        $bodyNodes = $xpath->query('/w:document/w:body/*');
        if (! $bodyNodes) {
            return null;
        }

        $parts = [];
        foreach ($bodyNodes as $node) {
            if ($node->localName === 'p') {
                $paragraphText = $this->extractDocxParagraphText($xpath, $node);
                if ($paragraphText === '') {
                    continue;
                }
                $styleVal = $xpath->evaluate('string(.//w:pPr/w:pStyle/@w:val)', $node);
                $isHeading = is_string($styleVal) && stripos($styleVal, 'heading') !== false;
                $parts[] = $isHeading
                    ? '<h5 class="font-weight-bold text-dark mt-2 mb-1">' . e($paragraphText) . '</h5>'
                    : '<p class="mb-1 text-dark" style="line-height: 1.6;">' . nl2br(e($paragraphText)) . '</p>';
            } elseif ($node->localName === 'tbl') {
                $rowsHtml = '';
                foreach ($xpath->query('.//w:tr', $node) as $row) {
                    $cellsHtml = '';
                    foreach ($xpath->query('./w:tc', $row) as $cell) {
                        $cellLines = [];
                        foreach ($xpath->query('.//w:p', $cell) as $cellPara) {
                            $t = $this->extractDocxParagraphText($xpath, $cellPara);
                            if ($t !== '') {
                                $cellLines[] = e($t);
                            }
                        }
                        $cellsHtml .= '<td class="p-75 border">' . implode('<br>', $cellLines) . '</td>';
                    }
                    if ($cellsHtml !== '') {
                        $rowsHtml .= '<tr>' . $cellsHtml . '</tr>';
                    }
                }
                if ($rowsHtml !== '') {
                    $parts[] = '<div class="table-responsive mb-2"><table class="table table-sm table-bordered mb-0">' . $rowsHtml . '</table></div>';
                }
            }
        }

        if (empty($parts)) {
            return '<p class="text-muted font-italic mb-0">This DOCX document appears to have no extractable text.</p>';
        }

        return implode("\n", $parts);
    }

    private function extractDocxParagraphText(\DOMXPath $xpath, \DOMNode $paragraphNode): string
    {
        $buffer = '';
        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $paragraphNode) as $token) {
            if ($token->localName === 'tab') {
                $buffer .= "\t";
            } elseif ($token->localName === 'br') {
                $buffer .= "\n";
            } else {
                $buffer .= $token->textContent;
            }
        }

        return trim($buffer);
    }
}
