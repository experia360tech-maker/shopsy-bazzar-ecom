<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Support\ArrivalWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private function catalog(Request $request): Builder
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'sale' => ['sometimes', 'boolean'],
        ]);

        $query = Product::visible()->with(['category', 'vendor.vendorProfile']);

        // Category slug also includes all of its subcategories
        if ($request->filled('category')) {
            $slugs = $request->category === 'women'
                ? ['women', 'women-ethnic', 'women-western']
                : [$request->category];
            $ids = Category::active()->whereIn('slug', $slugs)->get()
                ->flatMap(fn (Category $category): array => [$category->id, ...$category->descendantIds()])
                ->unique();
            $query->whereIn('category_id', $ids);
        }

        if ($request->boolean('sale')) {
            $query->whereColumn('compare_at_price', '>', 'price');
        }

        return $query;
    }

    public function latestArrivals(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $window = ArrivalWindow::current($request);
        $products = $this->catalog($request)
            ->where('created_at', '>', $window->cutoff)
            ->where('created_at', '<=', $window->now)
            ->latest()->orderByDesc('id')
            ->paginate($request->integer('per_page', 12))->withQueryString();

        return ProductResource::collection($products)->additional(['duration_days' => $window->days]);
    }

    public function index(Request $request)
    {
        $query = $this->catalog($request)
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->filled('vendor_id'), fn ($q) => $q->where('vendor_id', $request->vendor_id))
            ->when(is_numeric($request->min_price), fn ($q) => $q->where('price', '>=', $request->min_price))
            ->when(is_numeric($request->max_price), fn ($q) => $q->where('price', '<=', $request->max_price))
            ->when(is_numeric($request->min_rating), fn ($q) => $q->where('rating_avg', '>=', $request->min_rating));

        match ($request->sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->latest(),
        };

        return ProductResource::collection(
            $query->orderByDesc('id')
                ->paginate(min($request->integer('per_page', 12), 50))
                ->withQueryString()
        );
    }

    public function show(string $slug)
    {
        $product = Product::visible()
            ->with(['category', 'vendor.vendorProfile'])
            ->where('slug', $slug)
            ->firstOrFail();

        if ($product->variant_group !== null) {
            $product->setRelation('variants', Product::visible()->where('vendor_id', $product->vendor_id)->where('variant_group', $product->variant_group)->orderBy('id')->get());
        }

        return new ProductResource($product);
    }
}
