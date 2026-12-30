<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbumPhoto;
use App\Models\GalleryCategory;
use App\Models\MediaAsset;
use App\Models\PhotoAlbum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryManagementController extends Controller
{
    public function overview(Request $request) { $this->permission($request, 'gallery.view'); return $this->statistics($request); }

    public function statistics(Request $request)
    {
        $this->permission($request, 'gallery.view');
        $q = $this->albumQuery($request);
        return response()->json(['data' => [
            'total_albums' => (clone $q)->count(),
            'published_albums' => (clone $q)->where('publication_status', 'published')->where('visibility', 'public_approved')->count(),
            'draft_albums' => (clone $q)->whereIn('publication_status', ['draft', 'revision_requested'])->count(),
            'pending_review' => (clone $q)->where('publication_status', 'pending_review')->count(),
            'featured_albums' => (clone $q)->where('is_featured', true)->count(),
            'photos' => DB::table('gallery_album_photos')->whereNull('archived_at')->count(),
            'pending_photos' => DB::table('gallery_album_photos')->where('approval_status', 'pending_review')->whereNull('archived_at')->count(),
            'storage_bytes' => (int) DB::table('media_assets')->sum('size_bytes'),
        ]]);
    }

    public function categories(Request $request) { $this->permission($request, 'gallery.view'); return response()->json(['data' => GalleryCategory::where('status', 'active')->orderBy('display_order')->orderBy('name')->get()]); }

    public function createCategory(Request $request)
    {
        $this->permission($request, 'gallery.manage_categories');
        $data = $request->validate(['name' => 'required|string|max:150', 'myanmar_name' => 'nullable|string|max:150', 'code' => 'required|string|max:60|unique:gallery_categories,code', 'description' => 'nullable|string', 'icon' => 'nullable|string|max:60', 'color' => 'nullable|string|max:20', 'display_order' => 'nullable|integer|min:0', 'status' => 'nullable|in:active,archived']);
        return response()->json(['data' => GalleryCategory::create($data)], 201);
    }

    public function updateCategory(Request $request, int $category)
    {
        $this->permission($request, 'gallery.manage_categories');
        $row = GalleryCategory::findOrFail($category);
        $row->update($request->validate(['name' => 'sometimes|string|max:150', 'myanmar_name' => 'nullable|string|max:150', 'description' => 'nullable|string', 'icon' => 'nullable|string|max:60', 'color' => 'nullable|string|max:20', 'display_order' => 'nullable|integer|min:0', 'status' => 'nullable|in:active,archived']));
        return response()->json(['data' => $row]);
    }

    public function albums(Request $request)
    {
        $this->permission($request, 'gallery.view');
        $q = $this->albumQuery($request)->with('category')->withCount(['galleryPhotos as photo_count' => fn ($x) => $x->whereNull('archived_at')]);
        if ($request->filled('search')) { $term = $request->string('search')->toString(); $q->where(fn ($x) => $x->where('title', 'ilike', "%{$term}%")->orWhere('title_my', 'ilike', "%{$term}%")); }
        foreach (['publication_status', 'visibility', 'year', 'fellowship_id', 'category_id'] as $field) if ($request->filled($field)) $q->where($field, $request->input($field));
        if ($request->boolean('archived')) $q->whereNotNull('archived_at'); else $q->whereNull('archived_at');
        return response()->json(['data' => $q->orderByDesc('album_date')->orderByDesc('created_at')->paginate(min(max($request->integer('per_page', 20), 1), 100))]);
    }

    public function storeAlbum(Request $request)
    {
        $this->permission($request, 'gallery.create_album');
        $data = $request->validate($this->albumRules());
        $this->assertScope($request, $data['fellowship_id'] ?? null);
        $slug = $data['slug'] ?? Str::slug($data['title']);
        abort_if(PhotoAlbum::where('slug', $slug)->exists(), 422, 'This album slug is already in use.');
        $album = DB::transaction(function () use ($request, $data, $slug) {
            $album = PhotoAlbum::create([...$data, 'slug' => $slug, 'publication_status' => $data['publication_status'] ?? 'draft', 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $this->logHistory($album->id, 'created', $request, ['title' => $album->title]);
            return $album;
        });
        return response()->json(['data' => $album->load('category')], 201);
    }

    public function show(Request $request, int $album)
    {
        $this->permission($request, 'gallery.view');
        $row = $this->findAlbum($album); $this->assertViewScope($request, $row);
        return response()->json(['data' => $this->albumPayload($row)]);
    }

    public function updateAlbum(Request $request, int $album)
    {
        $this->permission($request, 'gallery.update_album');
        $row = $this->findAlbum($album); $this->assertViewScope($request, $row);
        abort_if($row->archived_at, 422, 'Archived albums must be restored before editing.');
        $data = $request->validate($this->albumRules(true)); $this->assertScope($request, $data['fellowship_id'] ?? $row->fellowship_id);
        if (isset($data['slug']) && PhotoAlbum::where('slug', $data['slug'])->where('id', '!=', $row->id)->exists()) abort(422, 'This album slug is already in use.');
        $row->update([...$data, 'updated_by' => $request->user()->id]); $this->logHistory($row->id, 'updated', $request);
        return response()->json(['data' => $row->fresh('category')]);
    }

    public function submit(Request $request, int $album) { return $this->changePublication($request, $album, 'submit_review', 'pending_review', 'gallery.submit_review'); }
    public function approve(Request $request, int $album) { $this->permission($request, 'gallery.review'); $row = $this->findAlbum($album); abort_if($row->created_by === $request->user()->id, 403, 'Authors cannot approve their own album.'); $row->update(['publication_status' => 'approved', 'updated_by' => $request->user()->id]); $this->logHistory($row->id, 'approved', $request); return response()->json(['message' => 'Album approved for publication.']); }
    public function publish(Request $request, int $album) { $this->permission($request, 'gallery.publish'); $row = $this->findAlbum($album); abort_if($row->publication_status === 'pending_review', 422, 'Approve this album before publishing.'); $this->ensurePublishable($row); $row->update(['publication_status' => 'published', 'visibility' => 'public_approved', 'is_public' => true, 'updated_by' => $request->user()->id]); $this->logHistory($row->id, 'published', $request); return response()->json(['message' => 'Album published.']); }
    public function unpublish(Request $request, int $album) { $this->permission($request, 'gallery.unpublish'); return $this->setAlbumStatus($request, $album, 'unpublished', 'private', 'unpublished'); }
    public function archive(Request $request, int $album) { $this->permission($request, 'gallery.archive_album'); return $this->setAlbumStatus($request, $album, 'archived', 'private', 'archived', true); }
    public function restore(Request $request, int $album) { $this->permission($request, 'gallery.restore_album'); return $this->setAlbumStatus($request, $album, 'draft', 'private', 'restored', false); }

    public function photos(Request $request, int $album)
    {
        $this->permission($request, 'gallery.view'); $row = $this->findAlbum($album); $this->assertViewScope($request, $row);
        $photos = GalleryAlbumPhoto::with('media')->where('album_id', $row->id)->whereNull('archived_at')->orderBy('sort_order')->orderBy('id')->get()->map(fn ($photo) => $this->photoPayload($photo));
        return response()->json(['data' => ['album' => $row, 'photos' => $photos]]);
    }

    public function uploadPhotos(Request $request, int $album)
    {
        $this->permission($request, 'gallery.upload_photos'); $row = $this->findAlbum($album); $this->assertViewScope($request, $row);
        $request->validate(['files' => 'required|array|min:1|max:50', 'files.*' => 'file|mimes:jpg,jpeg,png,webp|max:20480']);
        $created = [];
        foreach ($request->file('files', []) as $file) {
            $path = $file->store('private/gallery');
            $asset = MediaAsset::create(['storage_disk' => config('filesystems.default', 'local'), 'storage_key' => $path, 'original_filename' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'size_bytes' => $file->getSize() ?: 0, 'checksum' => @hash_file('sha256', $file->getRealPath()), 'processing_status' => 'uploaded', 'visibility' => 'private', 'uploaded_by' => $request->user()->id]);
            $created[] = GalleryAlbumPhoto::create(['album_id' => $row->id, 'media_asset_id' => $asset->id, 'approval_status' => 'pending_review', 'visibility' => 'private', 'processing_status' => 'uploaded', 'sort_order' => ((int) GalleryAlbumPhoto::where('album_id', $row->id)->max('sort_order')) + count($created) + 1]);
            $this->logHistory($row->id, 'photo_uploaded', $request, ['media_asset_id' => $asset->id]);
        }
        return response()->json(['data' => collect($created)->map(fn ($photo) => $this->photoPayload($photo->load('media')))], 201);
    }

    public function photo(Request $request, int $photo) { $this->permission($request, 'gallery.view'); $row = GalleryAlbumPhoto::with(['media', 'album'])->findOrFail($photo); $this->assertViewScope($request, $row->album); return response()->json(['data' => $this->photoPayload($row)]); }
    public function updatePhoto(Request $request, int $photo) { $this->permission($request, 'gallery.update_photos'); $row = GalleryAlbumPhoto::with('album')->findOrFail($photo); $this->assertViewScope($request, $row->album); $row->update($request->validate(['caption' => 'nullable|string|max:2000', 'caption_my' => 'nullable|string|max:2000', 'alt_text' => 'nullable|string|max:500', 'alt_text_my' => 'nullable|string|max:500', 'sort_order' => 'nullable|integer|min:0', 'visibility' => 'nullable|in:private,public_approved'])); return response()->json(['data' => $this->photoPayload($row->fresh('media'))]); }
    public function approvePhoto(Request $request, int $photo) { $this->permission($request, 'gallery.review'); $row = GalleryAlbumPhoto::with('album')->findOrFail($photo); $row->update(['approval_status' => 'approved', 'visibility' => 'public_approved']); DB::table('gallery_photo_reviews')->insert(['gallery_album_photo_id' => $row->id, 'reviewer_id' => $request->user()->id, 'decision' => 'approved', 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Photo approved.']); }
    public function archivePhoto(Request $request, int $photo) { $this->permission($request, 'gallery.archive_photos'); $row = GalleryAlbumPhoto::with('album')->findOrFail($photo); $row->update(['archived_at' => now(), 'visibility' => 'private']); return response()->json(['message' => 'Photo archived.']); }
    public function retryProcessing(Request $request, int $photo) { $this->permission($request, 'gallery.upload_photos'); $row = GalleryAlbumPhoto::with('media')->findOrFail($photo); $row->update(['processing_status' => 'queued']); $row->media?->update(['processing_status' => 'queued']); return response()->json(['message' => 'Photo queued for processing.']); }
    public function setCover(Request $request, int $album) { $this->permission($request, 'gallery.update_album'); $row = $this->findAlbum($album); $data = $request->validate(['photo_id' => 'required|exists:gallery_album_photos,id']); $photo = GalleryAlbumPhoto::where('id', $data['photo_id'])->where('album_id', $row->id)->firstOrFail(); $row->update(['cover_url' => 'media:'.$photo->media_asset_id]); return response()->json(['message' => 'Album cover selected.']); }

    public function history(Request $request, int $album) { $this->permission($request, 'gallery.view'); $row = $this->findAlbum($album); return response()->json(['data' => DB::table('gallery_history')->where('album_id', $row->id)->latest()->paginate(50)]); }
    public function analytics(Request $request, int $album) { $this->permission($request, 'gallery.view_analytics'); $row = $this->findAlbum($album); return response()->json(['data' => ['views' => DB::table('gallery_view_events')->where('album_id', $row->id)->count(), 'daily_views' => DB::table('gallery_view_events')->where('album_id', $row->id)->selectRaw('DATE(created_at) day, COUNT(*) views')->groupByRaw('DATE(created_at)')->orderBy('day')->get()]]); }
    public function consents(Request $request) { $this->permission($request, 'gallery.manage_consents'); return response()->json(['data' => DB::table('gallery_consent_records')->latest()->paginate(50)]); }
    public function createConsent(Request $request) { $this->permission($request, 'gallery.manage_consents'); $data = $request->validate(['album_id' => 'nullable|exists:photo_albums,id', 'media_asset_id' => 'nullable|exists:media_assets,id', 'subject_reference' => 'nullable|string|max:180', 'purpose' => 'nullable|string|max:180', 'audience_scope' => 'nullable|string|max:120', 'status' => 'nullable|in:pending,granted,withdrawn,expired', 'effective_date' => 'nullable|date', 'expires_on' => 'nullable|date', 'evidence_reference' => 'nullable|string|max:1000']); $data['recorded_by'] = $request->user()->id; $id = DB::table('gallery_consent_records')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('gallery_consent_records')->find($id)], 201); }
    public function withdrawConsent(Request $request, int $consent) { $this->permission($request, 'gallery.manage_consents'); DB::table('gallery_consent_records')->where('id', $consent)->update(['status' => 'withdrawn', 'withdrawn_at' => now(), 'updated_at' => now()]); return response()->json(['message' => 'Consent withdrawn.']); }
    public function mediaLibrary(Request $request) { $this->permission($request, 'gallery.view'); $q = MediaAsset::query()->latest(); if ($request->filled('processing_status')) $q->where('processing_status', $request->input('processing_status')); return response()->json(['data' => $q->paginate(50)->through(fn ($item) => $this->mediaPayload($item))]); }
    public function mediaUsage(Request $request, int $media) { $this->permission($request, 'gallery.view'); $asset = MediaAsset::findOrFail($media); return response()->json(['data' => ['media' => $this->mediaPayload($asset), 'albums' => DB::table('gallery_album_photos')->join('photo_albums', 'photo_albums.id', '=', 'gallery_album_photos.album_id')->where('media_asset_id', $asset->id)->select('photo_albums.id', 'photo_albums.title', 'gallery_album_photos.approval_status')->get()]]); }
    public function downloadMedia(Request $request, int $media) { $this->permission($request, 'gallery.download_original'); $asset = MediaAsset::findOrFail($media); abort_unless(Storage::disk($asset->storage_disk)->exists($asset->storage_key), 404, 'Media file is not available.'); return Storage::disk($asset->storage_disk)->download($asset->storage_key, $asset->original_filename, ['Content-Type' => $asset->mime_type]); }
    public function publicMedia(int $media) { $asset = MediaAsset::findOrFail($media); $allowed = DB::table('gallery_album_photos')->join('photo_albums', 'photo_albums.id', '=', 'gallery_album_photos.album_id')->where('gallery_album_photos.media_asset_id', $asset->id)->where('gallery_album_photos.approval_status', 'approved')->where('gallery_album_photos.visibility', 'public_approved')->whereNull('gallery_album_photos.archived_at')->whereNull('photo_albums.archived_at')->where('photo_albums.status', 'active')->where('photo_albums.visibility', 'public_approved')->where('photo_albums.publication_status', 'published')->exists(); abort_unless($allowed, 404, 'Public media not found.'); $derivative = DB::table('media_derivatives')->where('media_asset_id', $asset->id)->whereIn('variant', ['public', 'web', 'thumbnail'])->where('processing_status', 'ready')->first(); abort_unless($derivative && Storage::disk($asset->storage_disk)->exists($derivative->storage_key), 404, 'Public derivative is not ready.'); return Storage::disk($asset->storage_disk)->response($derivative->storage_key, $asset->original_filename, ['Content-Type' => $derivative->mime_type ?: $asset->mime_type, 'Cache-Control' => 'public, max-age=86400']); }
    public function storageSummary(Request $request) { $this->permission($request, 'gallery.manage_storage'); return response()->json(['data' => ['assets' => MediaAsset::count(), 'bytes' => (int) MediaAsset::sum('size_bytes'), 'by_status' => MediaAsset::select('processing_status')->selectRaw('COUNT(*) total, SUM(size_bytes) bytes')->groupBy('processing_status')->get()]]); }

    public function publicAlbums(Request $request) { $q = $this->publicQuery()->with('category')->withCount(['galleryPhotos as photo_count' => fn ($x) => $x->whereNull('archived_at')->where('approval_status', 'approved')]); if ($request->filled('search')) { $term = $request->string('search')->toString(); $q->where(fn ($x) => $x->where('title', 'ilike', "%{$term}%")->orWhere('title_my', 'ilike', "%{$term}%")); } foreach (['category_id', 'year', 'event_id', 'fellowship_id'] as $field) if ($request->filled($field)) $q->where($field, $request->input($field)); if ($request->filled('category_slug')) $q->whereHas('category', fn ($category) => $category->where('slug', $request->string('category_slug'))); return response()->json(['data' => $q->paginate(min(max($request->integer('per_page', 12), 1), 50))]); }
    public function publicCategories() { return response()->json(['data' => GalleryCategory::where('status', 'active')->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'myanmar_name', 'code'])]); }
    public function publicAlbum(string $slug) { $album = $this->publicQuery()->where('slug', $slug)->first(); abort_unless($album, 404, 'Public album not found.'); DB::table('gallery_view_events')->insert(['album_id' => $album->id, 'source' => 'public', 'ip_address' => request()->ip(), 'created_at' => now()]); $photos = GalleryAlbumPhoto::with('media')->where('album_id', $album->id)->where('approval_status', 'approved')->where('visibility', 'public_approved')->whereNull('archived_at')->orderBy('sort_order')->get()->map(fn ($photo) => $this->photoPayload($photo, true)); $legacy = DB::table('photos')->where('photo_album_id', $album->id)->where('is_public', true)->get(); return response()->json(['data' => ['album' => $album, 'photos' => $photos->isNotEmpty() ? $photos : $legacy]]); }
    public function featured(Request $request) { return response()->json(['data' => $this->publicQuery()->where('is_featured', true)->orderBy('featured_priority')->paginate(min($request->integer('per_page', 12), 50))]); }
    public function memberAlbums(Request $request) { $this->permission($request, 'gallery.view'); return response()->json(['data' => $this->publicQuery()->paginate(20)]); }
    public function fellowshipAlbums(Request $request) { $this->permission($request, 'gallery.view'); $q = $this->albumQuery($request)->where('fellowship_id', $request->user()->member?->fellowships()->value('fellowship_id')); return response()->json(['data' => $q->paginate(20)]); }

    private function albumRules(bool $partial = false): array { $r = $partial ? 'sometimes' : 'required'; return ['title' => $r.'|string|max:220', 'title_my' => 'nullable|string|max:220', 'description' => 'nullable|string|max:5000', 'description_my' => 'nullable|string|max:5000', 'slug' => 'nullable|string|max:220', 'category_id' => 'nullable|exists:gallery_categories,id', 'year' => 'nullable|integer|min:1900|max:2200', 'fellowship_id' => 'nullable|exists:fellowships,id', 'fellowship_year_id' => 'nullable|exists:fellowship_years,id', 'event_id' => 'nullable|exists:events,id', 'activity_id' => 'nullable|exists:fellowship_activities,id', 'album_date' => 'nullable|date', 'event_date' => 'nullable|date', 'visibility' => 'nullable|in:private,church_members,public_approved', 'publication_status' => 'nullable|in:draft,pending_review,approved,published,unpublished,revision_requested', 'scheduled_at' => 'nullable|date', 'expires_at' => 'nullable|date', 'is_featured' => 'nullable|boolean', 'featured_priority' => 'nullable|integer|min:0']; }
    private function albumQuery(Request $request) { $q = PhotoAlbum::query(); if ($request->user()?->hasRole('fellowship_leader')) $q->whereIn('fellowship_id', $this->leaderIds($request)); return $q; }
    private function publicQuery() { return PhotoAlbum::query()->whereNull('archived_at')->where('status', 'active')->where('visibility', 'public_approved')->where('publication_status', 'published')->where(fn ($q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()))->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByDesc('album_date')->orderByDesc('year'); }
    private function publicCollection(Request $request) { return response()->json(['data' => $this->publicQuery()->paginate(min(max($request->integer('per_page', 12), 1), 50))]); }
    private function findAlbum(int $id): PhotoAlbum { return PhotoAlbum::findOrFail($id); }
    private function albumPayload(PhotoAlbum $album): array { return ['album' => $album->load('category'), 'photos' => GalleryAlbumPhoto::with('media')->where('album_id', $album->id)->whereNull('archived_at')->orderBy('sort_order')->get()->map(fn ($photo) => $this->photoPayload($photo))]; }
    private function photoPayload(GalleryAlbumPhoto $photo, bool $public = false): array { $media = $photo->media; return ['id' => $photo->id, 'album_id' => $photo->album_id, 'caption' => $photo->caption, 'caption_my' => $photo->caption_my, 'alt_text' => $photo->alt_text, 'sort_order' => $photo->sort_order, 'approval_status' => $photo->approval_status, 'processing_status' => $photo->processing_status, 'media' => $media ? ['id' => $media->id, 'filename' => $media->original_filename, 'mime_type' => $media->mime_type, 'size_bytes' => $media->size_bytes, 'width' => $media->width, 'height' => $media->height] : null]; }
    private function mediaPayload(MediaAsset $media): array { return ['id' => $media->id, 'filename' => $media->original_filename, 'mime_type' => $media->mime_type, 'size_bytes' => $media->size_bytes, 'processing_status' => $media->processing_status, 'visibility' => $media->visibility, 'created_at' => $media->created_at]; }
    private function changePublication(Request $request, int $album, string $event, string $status, string $permission) { $this->permission($request, $permission); $row = $this->findAlbum($album); $this->assertViewScope($request, $row); abort_if($row->archived_at, 422, 'Archived albums cannot be submitted.'); $row->update(['publication_status' => $status, 'updated_by' => $request->user()->id]); $this->logHistory($row->id, $event, $request); return response()->json(['message' => 'Album submitted for review.']); }
    private function setAlbumStatus(Request $request, int $album, string $status, string $visibility, string $event, bool $archive = false) { $row = $this->findAlbum($album); $row->update(['publication_status' => $status, 'visibility' => $visibility, 'is_public' => false, 'archived_at' => $archive ? now() : null, 'updated_by' => $request->user()->id]); $this->logHistory($row->id, $event, $request); return response()->json(['message' => 'Album '.$event.'.']); }
    private function ensurePublishable(PhotoAlbum $row): void { $pending = GalleryAlbumPhoto::where('album_id', $row->id)->whereNull('archived_at')->where('approval_status', '!=', 'approved')->exists(); abort_if($pending, 422, 'All gallery photos must be approved before publication.'); }
    private function logHistory(int $album, string $event, Request $request, array $metadata = []): void { DB::table('gallery_history')->insert(['album_id' => $album, 'event_type' => $event, 'actor_id' => $request->user()->id, 'metadata' => $metadata ? json_encode($metadata) : null, 'created_at' => now(), 'updated_at' => now()]); }
    private function assertViewScope(Request $request, PhotoAlbum $album): void { if ($request->user()?->hasRole('fellowship_leader') && $album->fellowship_id && !in_array((int) $album->fellowship_id, $this->leaderIds($request), true)) abort(403, 'This album is outside your fellowship scope.'); }
    private function assertScope(Request $request, ?int $fellowship): void { if ($fellowship && $request->user()?->hasRole('fellowship_leader')) abort_unless(in_array((int) $fellowship, $this->leaderIds($request), true), 403, 'This fellowship is outside your scope.'); }
    private function leaderIds(Request $request): array { $user = $request->user(); $ids = DB::table('fellowship_leaderships')->where('user_id', $user->id)->where('is_active', true)->pluck('fellowship_id')->all(); if ($user->member_id) $ids = array_merge($ids, DB::table('fellowship_leadership_terms')->where('member_id', $user->member_id)->where('status', 'active')->pluck('fellowship_id')->all()); return array_values(array_unique(array_map('intval', $ids))); }
    private function permission(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage the gallery.'); }
}
