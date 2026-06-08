<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = Media::query();
        if ($q = $request->query('q')) {
            $query->where('filename', 'like', "%{$q}%");
        }

        return MediaResource::collection(
            $query->orderByDesc('created_at')->paginate((int) $request->query('per_page', 30))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,svg'],
        ]);

        $store = app('current.store');
        $created = [];

        foreach ($request->file('files', []) as $file) {
            $name = Str::random(24).'.'.$file->getClientOriginalExtension();
            $path = "stores/{$store->id}/media/{$name}";
            Storage::disk('public')->putFileAs(dirname($path), $file, basename($path));

            $url = Storage::disk('public')->url($path);

            [$w, $h] = [null, null];
            try {
                if (str_starts_with($file->getMimeType(), 'image/') && extension_loaded('gd')) {
                    [$w, $h] = getimagesize($file->getRealPath()) ?: [null, null];
                }
            } catch (\Throwable) {
                // ignore
            }

            $media = Media::create([
                'filename' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'url' => $url,
                'width' => $w,
                'height' => $h,
            ]);

            $created[] = $media;
        }

        return response()->json([
            'data' => MediaResource::collection(collect($created))->resolve(),
        ], 201);
    }

    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
