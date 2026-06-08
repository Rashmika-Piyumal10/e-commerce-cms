<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Storefront\SectionTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\SectionUpdateRequest;
use App\Http\Resources\SectionResource;
use App\Models\Page;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SectionController extends Controller
{
    public function store(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string'],
            'position' => ['nullable', 'integer'],
        ]);

        if (! SectionTypes::exists($data['type'])) {
            return response()->json(['message' => 'Unknown section type.', 'errors' => ['type' => ['Unknown type']]], 422);
        }

        $defaults = SectionTypes::defaults($data['type']);
        $position = $data['position'] ?? ($page->sections()->max('position') + 1);

        $section = Section::create([
            'page_id' => $page->id,
            'type' => $data['type'],
            'position' => $position,
            'settings' => $defaults['settings'],
            'blocks' => $defaults['blocks'] ?? null,
        ]);

        return (new SectionResource($section))->response()->setStatusCode(201);
    }

    public function update(SectionUpdateRequest $request, Section $section): SectionResource
    {
        $data = $request->validated();
        $section->update($data);

        return new SectionResource($section->fresh());
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
        ]);

        DB::transaction(function () use ($page, $data) {
            foreach ($data['ids'] as $i => $id) {
                Section::query()->where('page_id', $page->id)->where('id', $id)->update(['position' => $i]);
            }
        });

        return response()->json(['ok' => true]);
    }
}
