<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;

class ProductController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('products.create', [
            'categories' => Category::query()->orderBy('category_name')->get(),
            'product' => null,
        ]);
    }

    public function store(StoreProductRequest $request, ProductService $productService): RedirectResponse
    {
        $data = $request->validated();
        $product = $productService->create(
            $request->user(),
            $data,
            $request->file('photos', []),
            $request->file('video'),
        );

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Barang berhasil dipublikasikan.');
    }

    public function show(Product $product): View
    {
        abort_unless(Gate::allows('view', $product), 404);

        if (request()->query('nego') === 'open') {
            Session::keep(['errors', '_old_input', 'success']);
        }

        $product->load([
            'media',
            'category',
            'seller:user_id,name,campus,cohort,profile_photo',
        ]);

        $relatedProducts = Product::query()
            ->where('status', 'tersedia')
            ->where('product_id', '!=', $product->product_id)
            ->where('category_id', $product->category_id)
            ->with([
                'media' => fn ($query) => $query
                    ->where('media_type', 'foto')
                    ->orderBy('display_order')
                    ->limit(1),
                'category',
                'seller:user_id,name,campus',
            ])
            ->withBoostFlag()
            ->boostedFirst()
            ->latest('created_at')
            ->limit(4)
            ->get();

        $product->load('activeBoost');
        $isFavorited = (bool) request()->user()?->favoriteProducts()->whereKey($product->product_id)->exists();
        $favoriteCount = $product->favoritedBy()->count();
        $hasOpenReport = (bool) request()->user()?->user_id
            && $product->reports()->where('reporter_id', request()->user()->user_id)->where('status', 'baru')->exists();

        return view('products.show', compact('product', 'relatedProducts', 'isFavorited', 'favoriteCount', 'hasOpenReport'));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        $product->load('media');
        $negotiationConversations = Conversation::query()
            ->where('product_id', $product->product_id)
            ->where('seller_id', $product->seller_id)
            ->with([
                'buyer:user_id,name,campus',
                'negotiations' => fn ($query) => $query
                    ->with('sender:user_id,name')
                    ->orderBy('created_at')
                    ->orderBy('negotiation_id'),
            ])
            ->orderByDesc('created_at')
            ->get();

        return view('products.edit', [
            'categories' => Category::query()->orderBy('category_name')->get(),
            'product' => $product,
            'negotiationConversations' => $negotiationConversations,
        ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        ProductService $productService,
    ): RedirectResponse {
        $data = $request->validated();
        $updatedProduct = $productService->update(
            $product,
            $data,
            $request->file('photos', []),
            $request->file('video'),
        );

        return redirect()
            ->route('products.show', $updatedProduct)
            ->with('success', 'Perubahan barang berhasil disimpan.');
    }

    public function markSold(Product $product, ProductService $productService): RedirectResponse
    {
        Gate::authorize('updateStatus', $product);
        $productService->markSold($product);

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Barang ditandai terjual.');
    }

    public function destroy(Product $product, ProductService $productService): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $deleted = $productService->delete($product);

        return redirect()
            ->route('home')
            ->with('success', $deleted
                ? 'Postingan barang berhasil dihapus.'
                : 'Postingan barang diarsipkan dan tidak tampil lagi. Riwayat chat dan transaksinya tetap tersimpan.');
    }
}
