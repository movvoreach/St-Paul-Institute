<?php

namespace App\Http\Controllers\Api\Media;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaAssetApiController extends Controller
{
    use ScopesCourseAccess;

    /** Campus media (no course) is public; course media follows the course's study rules. */
    private function mayOpen(?\App\Models\User $user, MediaAsset $asset): bool
    {
        if (! $asset->course_id) {
            return true;
        }
        $course = \App\Models\Course::find($asset->course_id);

        return $course && $this->canStudyCourse($user, $course);
    }

    private const PHOTO_MIMES = 'jpg,jpeg,png,webp,gif,heic';
    private const VIDEO_MIMES = 'mp4,mov,m4v,webm,avi,mkv,3gp';
    // 300 MB (value is in kilobytes)
    private const MAX_UPLOAD_KB = 307200;

    /**
     * Display a listing of media assets (photos and videos).
     */
    public function index(Request $request): JsonResponse
    {
        $query = MediaAsset::query();

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->integer('event_id'));
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('title_kh', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        // Media attached to a course is listed only for people who may study that course.
        $user = $request->user('sanctum');
        $assets = $query->orderByDesc('is_featured')->latest()->get()
            ->filter(fn (MediaAsset $a) => $this->mayOpen($user, $a))->values();

        return response()->json([
            'status' => 'success',
            'count' => $assets->count(),
            'data' => $assets,
        ]);
    }

    /**
     * Store a new media asset. Accepts EITHER a real uploaded file (multipart "file")
     * OR an external "file_url". Only teachers and admins may call this (see routes).
     */
    public function store(Request $request): JsonResponse
    {
        $type = $request->input('type');
        $mimes = $type === 'video' ? self::VIDEO_MIMES : self::PHOTO_MIMES;

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_kh' => 'nullable|string|max:255',
            'type' => 'required|in:video,photo',
            'file' => 'required_without:file_url|file|mimes:'.$mimes.'|max:'.self::MAX_UPLOAD_KB,
            'file_url' => 'required_without:file|nullable|url',
            'thumbnail' => 'nullable|image|max:10240',
            'thumbnail_url' => 'nullable|url',
            'duration_seconds' => 'nullable|integer|min:0',
            'course_id' => 'nullable|exists:courses,course_id',
            'event_id' => 'nullable|exists:events,id',
            'category' => 'nullable|string|in:lecture,lab,workshop,campus_life,graduation',
            'description' => 'nullable|string',
            'is_featured' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $data = collect($validated)->except(['file', 'thumbnail'])->all();
        $data['author_name'] = $user?->name ?? 'Saint Paul Institute';
        $data['uploaded_by'] = $user?->id;
        $data['category'] = $data['category'] ?? 'campus_life';
        if (! $user->hasRole(['super-admin', 'admin'])) {
            $data['is_featured'] = false; // only admins pick what is featured on the home screen
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $folder = $type === 'video' ? 'media/videos' : 'media/photos';
            $data['file_path'] = $file->store($folder, 'public');
            $data['file_url'] = '';
            $data['file_size_bytes'] = $file->getSize();
            $data['mime_type'] = $file->getMimeType();
        }

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('media/thumbnails', 'public');
        }

        $asset = MediaAsset::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Media asset stored successfully.',
            'data' => $asset->fresh(),
        ], 201);
    }

    /**
     * Display the specified media asset and increment its views count.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $asset = MediaAsset::findOrFail($id);
        abort_unless($this->mayOpen($request->user('sanctum'), $asset), 404);
        $asset->increment('views_count');

        return response()->json([
            'status' => 'success',
            'data' => $asset,
        ]);
    }

    /**
     * Stream the uploaded file. BinaryFileResponse handles HTTP Range requests,
     * so videos can seek and play on iOS/macOS AVPlayer and Android ExoPlayer.
     */
    public function file(int $id): BinaryFileResponse|RedirectResponse
    {
        $asset = MediaAsset::findOrFail($id);

        return $this->serve($asset->file_path, $asset->mime_type);
    }

    public function thumbnail(int $id): BinaryFileResponse|RedirectResponse
    {
        $asset = MediaAsset::findOrFail($id);

        return $this->serve($asset->thumbnail_path);
    }

    private function serve(?string $path, ?string $mime = null): BinaryFileResponse|RedirectResponse
    {
        $disk = Storage::disk('public');
        abort_unless($path && $disk->exists($path), 404);

        if (config('filesystems.disks.public.driver') === 's3') {
            return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(10)));
        }

        $headers = ['Cache-Control' => 'public, max-age=86400'];
        if ($mime) {
            $headers['Content-Type'] = $mime;
        }

        return response()->file($disk->path($path), $headers);
    }

    /**
     * Like/heart a media asset.
     */
    public function like(int $id): JsonResponse
    {
        $asset = MediaAsset::findOrFail($id);
        $asset->increment('likes_count');

        return response()->json([
            'status' => 'success',
            'likes_count' => $asset->fresh()->likes_count,
        ]);
    }

    /**
     * Remove a media asset. Admins can delete anything; teachers only their own uploads.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $asset = MediaAsset::findOrFail($id);
        $user = $request->user();

        $isAdmin = $user->hasRole(['super-admin', 'admin']);
        abort_unless($isAdmin || $asset->uploaded_by === $user->id, 403, 'You can only delete media you uploaded.');

        $files = array_filter([$asset->file_path, $asset->thumbnail_path]);
        $asset->delete();
        Storage::disk('public')->delete($files);

        return response()->json([
            'status' => 'success',
            'message' => 'Media asset deleted successfully.',
        ]);
    }
}
