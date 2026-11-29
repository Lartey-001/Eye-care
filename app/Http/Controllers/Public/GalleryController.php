<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public gallery. Only entries an administrator has published are ever queried (§4.5).
 */
class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = GalleryCategory::query()
            ->whereHas('entries', fn ($query) => $query->published())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $activeCategory = $categories->firstWhere('slug', (string) $request->query('category'));

        $entries = GalleryEntry::published()
            ->with('category')
            ->when($activeCategory, fn ($query) => $query->where('gallery_category_id', $activeCategory->id))
            ->latest('published_at')
            ->latest('id')
            ->paginate(config('eyecare.gallery.per_page'))
            ->withQueryString();

        return view('public.gallery', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'entries' => $entries,
        ]);
    }
}
