<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    public function index()
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $base = rtrim(config('app.url'), '/');
            $urls = [['loc' => $base.'/', 'lastmod' => null]];

            $products = Product::query()
                ->available()
                ->where('stock', '>', 0)
                ->orderByDesc('updated_at')
                ->limit(5000)
                ->get(['product_id', 'updated_at']);

            foreach ($products as $product) {
                $urls[] = [
                    'loc' => $base.route('products.show', $product, false),
                    'lastmod' => $product->updated_at,
                ];
            }

            $stores = User::query()
                ->where('is_active', true)
                ->whereHas('products', fn ($query) => $query->available()->where('stock', '>', 0))
                ->orderByDesc('updated_at')
                ->limit(2000)
                ->get(['user_id', 'updated_at']);

            foreach ($stores as $store) {
                $urls[] = [
                    'loc' => $base.route('store.show', $store, false),
                    'lastmod' => $store->updated_at,
                ];
            }

            foreach (['about', 'faq'] as $name) {
                if (Route::has($name)) {
                    $urls[] = [
                        'loc' => $base.route($name, [], false),
                        'lastmod' => null,
                    ];
                }
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach ($urls as $url) {
                $out .= '<url><loc>'.e($url['loc']).'</loc>';
                if ($url['lastmod']) {
                    $out .= '<lastmod>'.Carbon::parse($url['lastmod'])->toAtomString().'</lastmod>';
                }
                $out .= "</url>\n";
            }

            return $out.'</urlset>';
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
