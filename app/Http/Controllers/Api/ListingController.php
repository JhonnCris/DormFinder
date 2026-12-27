<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Services\PhotoRehoster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ListingController extends Controller
{
    private const MAX_PHOTOS = 6;

    /** Public search: filters, radius search, map-bounds search, sorting. */
    public function index(Request $request)
    {
        $f = $request->validate([
            'q'         => 'nullable|string|max:100',
            'type'      => 'nullable|in:' . implode(',', array_keys(Listing::TYPES)),
            'gender'    => 'nullable|in:male,female',
            'min_price' => 'nullable|integer|min:0',
            'max_price' => 'nullable|integer|min:0',
            'amenities'   => 'nullable|array',
            'amenities.*' => 'string|max:50',
            'available' => 'nullable|boolean',
            'priced'    => 'nullable|boolean',
            'with_photos' => 'nullable|boolean',
            'saved'     => 'nullable|boolean',
            'page'      => 'sometimes|integer|min:1|max:1000000',
            'ids'       => 'nullable|array|max:50',
            'ids.*'     => 'integer',
            'lat'       => 'nullable|numeric|between:-90,90|required_with:lng',
            'lng'       => 'nullable|numeric|between:-180,180|required_with:lat',
            'radius'    => 'nullable|numeric|min:0.1|max:50',      // km
            'south'     => 'nullable|numeric', 'north' => 'nullable|numeric',
            'west'      => 'nullable|numeric', 'east'  => 'nullable|numeric',
            'sort'      => 'nullable|in:newest,price_asc,price_desc,rating,nearest',
            'per_page'  => 'nullable|integer|min:1|max:200',
        ]);

        if ($request->boolean('saved')) {
            $user = $request->user('sanctum');
            abort_unless($user, 401, 'Log in to see saved places.');

            return response()->json($this->search($f, $user->id))->header('Cache-Control', 'private, no-store');
        }

        // Public searches are identical for everyone, so keep each answer for a minute.
        // Saving a listing, photo or review bumps the cache version (see Listing::flushCache).
        $version = Cache::get('listings:version', 1);
        $key = "listings:v$version:".md5(http_build_query($request->query()));

        return response()->json(Cache::remember($key, 60, fn () => $this->search($f)));
    }

    private function search(array $f, ?int $savedBy = null): array
    {
        $hasPoint = isset($f['lat'], $f['lng']);
        $sort = $f['sort'] ?? 'newest';

        $query = Listing::query()->approved();
        if ($savedBy !== null) {
            $query->whereHas('favoritedBy', fn ($users) => $users->whereKey($savedBy));
        }

        if ($hasPoint) {
            $query->near((float) $f['lat'], (float) $f['lng'], (float) ($f['radius'] ?? 5));
        }

        $query->with(['photos', 'amenities'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->filter($f);

        match (true) {
            $sort === 'nearest' && $hasPoint => $query->orderBy('distance_km'),
            $sort === 'price_asc'            => $query->orderByRaw('price_min is null')->orderBy('price_min'),
            $sort === 'price_desc'           => $query->orderByRaw('price_min is null')->orderByDesc('price_min'),
            $sort === 'rating'               => $query->orderByDesc('reviews_avg_rating'),
            default                          => $query->orderByRaw("listings.source = 'owner' desc"),
        };

        return ListingResource::collection(
            $query->orderByDesc('listings.id')->paginate($f['per_page'] ?? 20)->withQueryString()
        )->response()->getData(true);
    }

    public function show(Request $request, Listing $listing)
    {
        $viewer = $request->user('sanctum');
        $canSeeAll = $viewer && ($viewer->isAdmin() || $viewer->id === $listing->user_id);

        abort_unless($listing->status === 'approved' || $canSeeAll, 404);

        $listing->load([
            'photos', 'amenities',
            'reviews' => fn ($r) => $r->with('user:id,name')->latest()->limit(30),
        ])->loadAvg('reviews', 'rating')->loadCount('reviews');

        return new ListingResource($listing);
    }

    public function mine(Request $request)
    {
        return ListingResource::collection(
            $request->user()->listings()->with(['photos', 'amenities'])->latest()->get()
        );
    }

    public function store(ListingRequest $request)
    {
        $user = $request->user();

        $this->ensurePhotoLimit($request);

        $listing = $user->listings()->make($request->safe()->except(['amenities', 'photos', 'photo_urls', 'remove_photo_ids']));
        $listing->status = $user->isAdmin() ? 'approved' : 'pending';
        $listing->price_confirmed_at = now();
        $listing->price_source = 'owner';
        $listing->save();

        $listing->amenities()->sync($request->input('amenities', []));
        Listing::flushCache();
        $this->storePhotos($listing, $request);

        return (new ListingResource($listing->load(['photos', 'amenities'])))
            ->response()->setStatusCode(201);
    }

    public function update(ListingRequest $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);

        $remove = $request->input('remove_photo_ids', []);
        $remaining = $listing->photos()->whereNotIn('id', $remove)->count();

        $this->ensurePhotoLimit($request, $remaining);

        $listing->fill($request->safe()->except(['amenities', 'photos', 'photo_urls', 'remove_photo_ids']));

        // Changing the price counts as confirming it today.
        if ($listing->isDirty(['price_min', 'price_max'])) {
            $listing->price_confirmed_at = now();
            $listing->price_source = 'owner';
        }

        // A rejected listing goes back into the review queue once the owner edits it.
        if ($listing->status === 'rejected' && !$request->user()->isAdmin()) {
            $listing->status = 'pending';
        }
        $listing->save();

        $listing->amenities()->sync($request->input('amenities', []));
        Listing::flushCache();

        $listing->photos()->whereIn('id', $remove)->get()->each(function ($photo) {
            if ($photo->path) Storage::disk('public')->delete($photo->path);
            $photo->delete();
        });
        $this->storePhotos($listing, $request);

        return new ListingResource($listing->load(['photos', 'amenities']));
    }

    /** Owner says "the price shown is still correct". */
    public function confirmPrice(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);

        $listing->forceFill(['price_confirmed_at' => now(), 'price_source' => 'owner'])->save();

        return new ListingResource($listing->load(['photos', 'amenities']));
    }

    public function destroy(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);

        Storage::disk('public')->deleteDirectory("listings/{$listing->id}");
        $listing->delete();

        return response()->noContent();
    }

    private function authorizeOwner(Request $request, Listing $listing): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $u->id === $listing->user_id, 403, 'This listing belongs to another owner.');
    }

    private function storePhotos(Listing $listing, Request $request): void
    {
        $sort = (int) $listing->photos()->max('sort');

        foreach ($request->file('photos', []) as $file) {
            $listing->photos()->create([
                'path' => $file->store("listings/{$listing->id}", 'public'),
                'sort' => ++$sort,
            ]);
        }

        foreach (array_unique($request->input('photo_urls', [])) as $url) {
            $photo = $listing->photos()->create(['url' => $url, 'sort' => ++$sort]);
            app(PhotoRehoster::class)->rehost($photo); // keeps the link if the copy fails
        }
    }

    /** Reject a combined set of uploaded files and linked photos above the product limit. */
    private function ensurePhotoLimit(Request $request, int $existing = 0): void
    {
        $incoming = count($request->file('photos', [])) + count(array_unique($request->input('photo_urls', [])));

        if ($existing + $incoming > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'A listing can have up to ' . self::MAX_PHOTOS . ' photos.',
            ]);
        }
    }
}
