<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TopicController extends Controller
{
    public function index(Request $request)
    {
        $query = Topic::query();

        // Base condition: only parent topics
        $query->where(function($q) {
            $q->whereNull('parent')->orWhere('parent', 0);
        });

        // Filter by created date
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $filterBy = $request->input('filter_by', 'topic'); // Default to topic
            $search = \App\Support\SecurityHelper::escapeLike($search);

            if ($filterBy == 'topic') {
                $query->where('name', 'like', '%' . $search . '%');
                $query->with('subtopics');
            } elseif ($filterBy == 'subtopic') {
                // Topic must have at least one subtopic matching the search
                $query->whereHas('subtopics', function($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                });

                // Also only load subtopics that match the search
                $query->with(['subtopics' => function($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                }]);
            }
        } else {
            // Eager load all subtopics
            $query->with('subtopics');
        }

        $topics = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();
            
        return view('admin.topics.index', compact('topics'));
    }

    public function add()
    {
        $topics = Topic::whereNull('parent')->orWhere('parent', 0)->get();
        $subjects = Subject::where('is_active', true)->orderBy('title')->get();
        return view('admin.topics.add', compact('topics', 'subjects'));
    }

    public function tree(Topic $topic)
    {
        $topic->load(['subject', 'subTopics' => function($q) {
            $q->with(['subTopics' => function($sq) {
                $sq->with('subTopics')->orderBy('name', 'asc');
            }])->orderBy('name', 'asc');
        }]);

        return response()->json([
            'success' => true,
            'topic' => [
                'id' => $topic->id,
                'name' => $topic->name,
                'code' => $topic->code,
                'subject_id' => $topic->subject_id,
                'subject' => $topic->subject ? $topic->subject->title : null,
                'subtopics_count' => $this->countAllSubtopics($topic),
                'subtopics' => $topic->subTopics->map(function($sub) {
                    return $this->formatTopicNode($sub);
                }),
            ]
        ]);
    }

    private function countAllSubtopics($topic)
    {
        $count = $topic->subTopics->count();
        foreach ($topic->subTopics as $child) {
            if ($child->subTopics && $child->subTopics->isNotEmpty()) {
                $count += $this->countAllSubtopics($child);
            }
        }
        return $count;
    }

    private function formatTopicNode($node)
    {
        return [
            'id' => $node->id,
            'name' => $node->name,
            'code' => $node->code,
            'parent' => $node->parent,
            'subject_id' => $node->subject_id,
            'created_at' => $node->created_at ? $node->created_at->format('d M Y') : 'N/A',
            'children' => $node->subTopics ? $node->subTopics->map(function($c) {
                return $this->formatTopicNode($c);
            }) : [],
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'topic_code' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer',
            'subject_id' => 'nullable|integer|exists:subjects,id',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $parentId = ($request->filled('parent_id') && (int) $request->parent_id > 0)
            ? (int) $request->parent_id
            : null;

        $parentTopic = null;
        if ($parentId !== null) {
            $parentTopic = Topic::find($parentId);
            if (! $parentTopic) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected parent topic was not found.',
                    ], 422);
                }
                return redirect()->back()->withInput()->withErrors(['parent_id' => 'Selected parent topic was not found.']);
            }
        }

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('topics', 'public');
        }

        $subjectId = $request->filled('subject_id')
            ? (int) $request->subject_id
            : ($parentTopic?->subject_id);

        $newTopic = Topic::create([
            'code' => $request->filled('topic_code') ? trim($request->topic_code) : null,
            'name' => trim($request->name),
            'parent' => $parentId,
            'subject_id' => $subjectId,
            'slug' => $this->generateUniqueSlug($request->name),
            'thumbnail' => $thumbnailPath,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $parentId ? 'Subtopic created successfully.' : 'Topic created successfully.',
                'topic' => $this->formatTopicNode($newTopic),
            ]);
        }

        return redirect()->route('topics')->with('success', 'Topic created successfully.');
    }

    public function edit(Topic $topic)
    {
        $categories = Topic::whereNull('parent')->orWhere('parent', 0)->where('id', '!=', $topic->id)->get();
        $subjects = Subject::where('is_active', true)->orderBy('title')->get();
        return view('admin.topics.edit', compact('topic', 'categories', 'subjects'));
    }

    public function update(Request $request, Topic $topic)
    {
        $request->validate([
            'topic_code' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer',
            'subject_id' => 'nullable|integer|exists:subjects,id',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $parentId = $topic->parent;
        $parentTopic = null;
        if ($request->has('parent_id')) {
            $parentId = ($request->parent_id && (int) $request->parent_id > 0) ? (int) $request->parent_id : null;
            if ($parentId !== null) {
                $blockedIds = array_merge([$topic->id], $this->collectDescendantIds($topic));
                if (in_array($parentId, $blockedIds, true)) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'A subtopic cannot be nested inside itself or its own children.',
                        ], 422);
                    }
                    return redirect()->back()->withInput()->withErrors(['parent_id' => 'A topic cannot be nested inside itself.']);
                }

                $parentTopic = Topic::find($parentId);
                if (! $parentTopic) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Selected parent topic was not found.',
                        ], 422);
                    }
                    return redirect()->back()->withInput()->withErrors(['parent_id' => 'Selected parent topic was not found.']);
                }
            }
        }

        $thumbnailPath = $topic->thumbnail;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('topics', 'public');
        }

        $trimmedName = trim($request->name);
        $slug = $trimmedName !== $topic->name
            ? $this->generateUniqueSlug($trimmedName, $topic->id)
            : $topic->slug;

        $subjectId = $request->has('subject_id')
            ? ($request->filled('subject_id') ? (int) $request->subject_id : $parentTopic?->subject_id)
            : $topic->subject_id;

        $topic->update([
            'code' => $request->has('topic_code')
                ? ($request->filled('topic_code') ? trim($request->topic_code) : null)
                : $topic->code,
            'name' => $trimmedName,
            'parent' => $parentId,
            'subject_id' => $subjectId,
            'slug' => $slug,
            'thumbnail' => $thumbnailPath,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $parentId ? 'Subtopic updated successfully.' : 'Topic updated successfully.',
                'topic' => $this->formatTopicNode($topic->fresh()),
            ]);
        }

        return redirect()->route('topics')->with('success', 'Topic updated successfully.');
    }

    public function destroy(Request $request, Topic $topic)
    {
        $isSubtopic = ! empty($topic->parent);

        try {
            DB::transaction(function () use ($topic) {
                $topic->delete();
            });
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete ' . ($isSubtopic ? 'subtopic' : 'topic') . ': ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->route('topics')->with('error', 'Failed to delete topic: ' . $e->getMessage());
        }

        $successMessage = $isSubtopic ? 'Subtopic deleted successfully.' : 'Topic deleted successfully.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
            ]);
        }

        return redirect()->route('topics')->with('success', $successMessage);
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug(trim($name)) ?: 'topic';
        $slug = $baseSlug;
        $count = 1;

        while (Topic::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $baseSlug . '-' . $count++;
        }

        return $slug;
    }

    private function collectDescendantIds(Topic $topic): array
    {
        $ids = [];
        foreach ($topic->subTopics()->get() as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->collectDescendantIds($child));
        }

        return $ids;
    }
}
