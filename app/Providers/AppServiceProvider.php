<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Footer;
use App\Models\Header;
use App\Models\News;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        Inertia::share([
            'header' => fn() => Header::first(),
            'headers' => fn() => Header::all(),
            'footer' => fn() => Footer::first(),
            'categories' => function () {
                return Category::with('subCategories')->get();
            },

            'breakingNews' => function () {
                return News::query()
                    ->select([
                        'id',
                        'title',
                        'slug',
                        'image',
                        'created_at',
                    ])
                    ->published()
                    ->where('breaking', 1)
                    ->latest('created_at')
                    ->limit(10)
                    ->get();
            },

            'sidebarLatest' => function () {
                return News::query()
                    ->select([
                        'id',
                        'title',
                        'slug',
                        'image',
                        'created_at',
                    ])
                    ->published()
                    ->latest('created_at')
                    ->limit(10)
                    ->get();
            },

            'sidebarPopular' => function () {
                $today = News::query()
                    ->select(['id', 'title', 'slug', 'image', 'total_view', 'created_at'])
                    ->published()
                    ->whereDate('created_at', today())
                    ->orderByDesc('total_view')
                    ->limit(10)
                    ->get();

                // আজকের নিউজ না থাকলে গত ৭ দিনের টপ নিউজ
                if ($today->isEmpty()) {
                    return News::query()
                        ->select(['id', 'title', 'slug', 'image', 'total_view', 'created_at'])
                        ->published()
                        ->where('created_at', '>=', now()->subDays(30))
                        ->orderByDesc('total_view')
                        ->limit(10)
                        ->get();
                }

                return $today;
            },
        ]);
    }
}
