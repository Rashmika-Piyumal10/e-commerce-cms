<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PageStoreRequest;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index(Request $request)
    {
        $q = Page::query();
        if ($s = $request->query('q')) {
            $q->where('title', 'like', "%{$s}%");
        }

        return PageResource::collection(
            $q->orderByDesc('is_home')->orderBy('title')
                ->paginate((int) $request->query('per_page', 25))
        );
    }

    public function store(PageStoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['title']);
        }
        $data['status'] = 'draft';
        $page = Page::create($data);

        return (new PageResource($page->load('sections')))->response()->setStatusCode(201);
    }

    public function show(Page $page): PageResource
    {
        return new PageResource($page->load('sections'));
    }

    public function update(PageStoreRequest $request, Page $page): PageResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($page, $data) {
            if (! empty($data['is_home'])) {
                Page::query()->where('id', '!=', $page->id)->update(['is_home' => false]);
            }
            $page->update($data);
        });

        return new PageResource($page->fresh('sections'));
    }

    public function destroy(Page $page): JsonResponse
    {
        if ($page->is_home) {
            return response()->json(['message' => 'Cannot delete the home page.'], 422);
        }
        $page->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function publish(Page $page): PageResource
    {
        $page->update(['status' => 'published', 'published_at' => now()]);

        return new PageResource($page->fresh('sections'));
    }

    public function duplicate(Page $page): JsonResponse
    {
        $clone = DB::transaction(function () use ($page) {
            $copy = $page->replicate(['is_home']);
            $copy->slug = $this->uniqueSlug($page->title.' Copy');
            $copy->title = $page->title.' (Copy)';
            $copy->status = 'draft';
            $copy->published_at = null;
            $copy->is_home = false;
            $copy->save();

            foreach ($page->sections as $section) {
                $s = $section->replicate(['page_id']);
                $s->page_id = $copy->id;
                $s->save();
            }

            return $copy;
        });

        return (new PageResource($clone->load('sections')))->response()->setStatusCode(201);
    }

    public function previewUrl(Page $page): JsonResponse
    {
        $url = URL::temporarySignedRoute('page.preview', now()->addMinutes(30), ['page' => $page->id]);

        return response()->json(['url' => $url]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;
        while (Page::where('slug', $slug)->exists()) {
            $slug = $base.'-'.($i++);
        }

        return $slug;
    }
}
