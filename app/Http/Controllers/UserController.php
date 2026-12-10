<?php

namespace App\Http\Controllers;

use App\Models\BloodGroup;
use App\Models\Category;
use App\Models\Division;
use App\Models\Education;
use App\Models\EducationYear;
use App\Models\Footer;
use App\Models\Motamot;
use App\Models\News;
use App\Models\NewsUserView;
use App\Models\NewsView;
use App\Models\Package;
use App\Models\PathockProfile;
use App\Models\Product;
use App\Models\ReporterArea;
use App\Models\ReporterProfile;
use App\Models\ReporterType;
use App\Models\SiteSetting;
use App\Models\StockMoney;
use App\Models\SubCategory;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class UserController extends Controller
{
    public function home(Request $request)
    {
        $newsColumns = [
            'id',
            'category_id',
            'subcategory_id',
            'title',
            'slug',
            'description',
            'image',
            'division_name',
            'created_at',
        ];

        $loadCategoryNews = function ($categories, int $perCategory = 5) use ($newsColumns) {
            $ids = $categories->pluck('id')->all();
            if (empty($ids)) {
                foreach ($categories as $cat) {
                    $cat->setRelation('news', collect());
                }
                return $categories;
            }

            $buffer = max(count($ids) * $perCategory * 4, 40);

            $allNews = News::query()
                ->select($newsColumns)
                ->with('categories:id')
                ->published()
                ->where(function ($q) use ($ids) {
                    $q->whereIn('category_id', $ids)
                        ->orWhereHas('categories', function ($cq) use ($ids) {
                            $cq->whereIn('categories.id', $ids);
                        });
                })
                ->latest('created_at')
                ->limit($buffer)
                ->get();

            // Bucket per category
            $grouped = [];
            foreach ($ids as $id) {
                $grouped[$id] = collect();
            }

            foreach ($allNews as $item) {
                $matched = [];

                if (in_array($item->category_id, $ids, true)) {
                    $matched[] = $item->category_id;
                }

                foreach (($item->categories ?? collect()) as $c) {
                    if (in_array($c->id, $ids, true)) {
                        $matched[] = $c->id;
                    }
                }

                foreach (array_unique($matched) as $cid) {
                    if ($grouped[$cid]->count() < $perCategory) {
                        $grouped[$cid]->push($item);
                    }
                }
            }

            foreach ($categories as $cat) {
                $cat->setRelation('news', $grouped[$cat->id] ?? collect());
            }

            return $categories;
        };

        $loadSubCategoryNews = function ($subCategories, int $perSub = 6) use ($newsColumns) {
            $ids = $subCategories->pluck('id')->all();

            if (empty($ids)) {
                foreach ($subCategories as $sub) {
                    $sub->setRelation('news', collect());
                }
                return $subCategories;
            }

            $buffer = max(count($ids) * $perSub * 4, 40);

            $allNews = News::query()
                ->select($newsColumns)
                ->with('subcategories:id')
                ->published()
                ->where(function ($q) use ($ids) {
                    $q->whereIn('subcategory_id', $ids)
                        ->orWhereHas('subcategories', function ($sq) use ($ids) {
                            $sq->whereIn('sub_categories.id', $ids);
                        });
                })
                ->latest('created_at')
                ->limit($buffer)
                ->get();

            $grouped = [];
            foreach ($ids as $id) {
                $grouped[$id] = collect();
            }

            foreach ($allNews as $item) {
                $matched = [];

                if (in_array($item->subcategory_id, $ids, true)) {
                    $matched[] = $item->subcategory_id;
                }

                foreach (($item->subcategories ?? collect()) as $s) {
                    if (in_array($s->id, $ids, true)) {
                        $matched[] = $s->id;
                    }
                }

                foreach (array_unique($matched) as $sid) {
                    if ($grouped[$sid]->count() < $perSub) {
                        $grouped[$sid]->push($item);
                    }
                }
            }

            foreach ($subCategories as $sub) {
                $sub->setRelation('news', $grouped[$sub->id] ?? collect());
            }

            return $subCategories;
        };

        $divisions = Division::query()
            ->select('id', 'name', 'bn_name', 'url')
            ->get();

        $video = Video::query()
            ->select('id', 'link', 'title')
            ->latest('created_at')
            ->limit(1)
            ->get();

        $videos = Video::query()
            ->select('id', 'link', 'title')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $homeCategories = Category::query()
            ->select('id', 'name', 'slug')
            ->whereIn('slug', ['jateey', 'sarades'])
            ->get();
        $loadCategoryNews($homeCategories, 5);

        $rajcategories = Category::query()
            ->select('id', 'name', 'slug')
            ->whereIn('slug', ['rajneeti', 'antrjatik', 'kheladhula'])
            ->get();
        $loadCategoryNews($rajcategories, 5);

        $techCategories = Category::query()
            ->select('id', 'name', 'slug')
            ->whereIn('slug', ['przukti', 'binodn'])
            ->get();
        $loadCategoryNews($techCategories, 10);

        $mainCategories = Category::query()
            ->select('id', 'name', 'slug')
            ->whereIn('slug', ['krrishi'])
            ->get();
        $loadCategoryNews($mainCategories, 6);

        $subCategories = SubCategory::query()
            ->select('id', 'category_id', 'name', 'slug')
            ->whereIn('slug', ['swasthz-oo-cikittsa', 'ain-adalt'])
            ->with('category:id,name,slug')
            ->get();
        $loadSubCategoryNews($subCategories, 6);

        $sompadokiyos = SubCategory::query()
            ->select('id', 'category_id', 'name', 'slug')
            ->whereIn('slug', ['orthneeti'])
            ->with('category:id,name,slug')
            ->get();
        $loadSubCategoryNews($sompadokiyos, 6);

        $dhormos = Category::query()
            ->select('id', 'name', 'slug')
            ->whereIn('slug', ['dhrm'])
            ->get();
        $loadCategoryNews($dhormos, 6);

        $subCategory = SubCategory::query()
            ->select('id', 'category_id', 'name', 'slug')
            ->where('slug', 'cakurir-khbr')
            ->with('category:id,name,slug')
            ->first();

        if ($subCategory) {
            $loadSubCategoryNews(collect([$subCategory]), 6);
        }

        $sarades = Category::query()
            ->select('id', 'name', 'slug')
            ->where('slug', 'sarades')
            ->first();

        $bivag = Category::query()
            ->select('id', 'name', 'slug')
            ->where('slug', 'bivageey-sngbad')
            ->with('subcategories')
            ->first();

        $tab = $request->query('tab', 'sarades');

        $allNewsQuery = News::query()
            ->select([
                'id',
                'category_id',
                'subcategory_id',
                'title',
                'slug',
                'image',
                'division_name',
                'created_at',
            ])
            ->published()
            ->latest('created_at');

        if ($tab !== 'sarades' && $bivag) {
            $sub = $bivag->subcategories->firstWhere('id', (int) $tab);
            if ($sub) {
                $allNewsQuery->where('division_name', $sub->name);
            }
        }

        $allNews = $allNewsQuery->paginate(6)->withQueryString();

        return Inertia::render('Home', [
            'divisions' => $divisions,
            'homeCategories' => $homeCategories,
            'rajcategories' => $rajcategories,
            'techCategories' => $techCategories,
            'subCategories' => $subCategories,
            'sompadokiyos' => $sompadokiyos,
            'subCategory' => $subCategory,
            'mainCategories' => $mainCategories,
            'sarades' => $sarades,
            'bivag' => $bivag,
            'allNews' => $allNews,
            'activeTab' => $tab,
            'video' => $video,
            'videos' => $videos,
            'dhormos' => $dhormos,
        ]);
    }

    public function allNews($categorySlug, $subcategorySlug = null)
    {
        $category = Category::where('slug', $categorySlug)->firstOrFail();

        $subcategory = null;
        if ($subcategorySlug) {
            $subcategory = SubCategory::where('slug', $subcategorySlug)
                ->where('category_id', $category->id)
                ->firstOrFail();
        }

        // Only published, non-scheduled news
        $baseQuery = News::where('status', 1)
            ->where(function ($q) {
                $q->whereNull('schedule')
                    ->orWhere('schedule', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expire')
                    ->orWhere('expire', '>=', now());
            });

        if ($subcategory) {
            $baseQuery->where(function ($q) use ($subcategory) {
                $q->where('subcategory_id', $subcategory->id)
                    ->orWhereHas(
                        'subcategories',
                        fn($sq) =>
                            $sq->where('subcategory_id', $subcategory->id)
                    );
            });
        } else {
            $baseQuery->where(function ($q) use ($category) {
                $q->where('category_id', $category->id)
                    ->orWhereHas(
                        'categories',
                        fn($cq) =>
                            $cq->where('category_id', $category->id)
                    );
            });
        }

        $featuredNews = (clone $baseQuery)
            ->where('featured', 1)
            ->latest('created_at')
            ->take(4)
            ->get();

        $news = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('featured', '!=', 1)->orWhereNull('featured');
            })
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('FrontEnd/AllNews/AllNews', [
            'category' => $category,
            'subcategory' => $subcategory,
            'featuredNews' => $featuredNews,
            'news' => $news,
        ]);
    }

    public function newsArchive(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $news = News::query()
            ->published()
            ->whereDate('created_at', $date)
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('FrontEnd/AllNews/Archive', [
            'news' => $news,
            'date' => $date,
        ]);
    }

    public function newsDetails($slug)
    {
        $news = News::with([
            'user.roles',
            'user.reporterProfile.divisionData',
            'user.reporterProfile.districtData',
            'user.reporterProfile.upazilaData',
            'user.reporterProfile.unionData',
            'user.reporterProfile.cityCorporationData',
            'user.reporterProfile.wardData',
            'comments',
            'publishedBy'
        ])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedNews = News::published()
            ->where('category_id', $news->category_id)
            ->where('id', '!=', $news->id)
            ->latest()
            ->paginate(6, ['*'], 'related_page')
            ->withQueryString();

        // Reporter Types
        if ($news->user && $news->user->reporterProfile) {
            $profile = $news->user->reporterProfile;

            $typeIds = array_filter(
                explode(',', $profile->reporter_types ?? ''),
                fn($id) => is_numeric($id)
            );

            $profile->types = !empty($typeIds)
                ? ReporterType::whereIn('id', $typeIds)->get()
                : collect();
        }

        // Today's earning-eligible views
        $news->current_view = NewsView::where('news_id', $news->id)
            ->whereDate('created_at', today())
            ->count();

        return Inertia::render('FrontEnd/AllNews/Details', [
            'news' => $news,
            'relatedNews' => $relatedNews,
        ]);
    }

    public function countView(Request $request)
    {
        $validated = $request->validate([
            'news_id' => ['required', 'integer', 'exists:news,id'],
        ]);

        $news = News::findOrFail($validated['news_id']);

        $user = Auth::user();

        $news->increment('total_view');

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'ভিউ থেকে আয় করতে পাঠক অ্যাকাউন্টে লগইন করুন।',
                'earned' => false,
            ]);
        }

        $isPathock = strtolower(trim((string) $user->role)) === 'pathock'
            || $user->roles()->where('name', 'pathock')->exists();

        if (!$isPathock) {
            return response()->json([
                'success' => false,
                'message' => 'শুধুমাত্র পাঠক অ্যাকাউন্ট থেকে ভিউ করে আয় করা যাবে।',
                'earned' => false,
            ]);
        }

        $userId = $user->id;

        // Check whether the news view was recorded today.
        $alreadyViewed = NewsView::where('news_id', $news->id)
            ->where('user_id', $userId)
            ->whereDate('created_at', today())
            ->exists();

        if (!$alreadyViewed) {
            NewsView::create([
                'news_id' => $news->id,
                'user_id' => $userId,
                'ip_address' => $request->ip(),
            ]);
        }

        // Check whether this user has already earned from this news today.
        $alreadyUserViewed = NewsUserView::where('user_id', $userId)
            ->where('news_id', $news->id)
            ->whereDate('created_at', today())
            ->exists();

        $earned = false;

        if (!$alreadyUserViewed) {
            NewsUserView::create([
                'user_id' => $userId,
                'news_id' => $news->id,
            ]);

            $siteSetting = SiteSetting::first();
            $perViewAmount = $siteSetting?->news_view ?? 0;

            $user->earning_from_views = ($user->earning_from_views ?? 0) + $perViewAmount;

            $user->marketing_wallet = ($user->marketing_wallet ?? 0) + $perViewAmount;

            $user->total_earning = ($user->total_earning ?? 0) + $perViewAmount;

            $user->save();

            $this->processMarketingWallet($user);

            $earned = true;
        }

        $currentView = NewsView::where('news_id', $news->id)
            ->whereDate('created_at', today())
            ->count();

        return response()->json([
            'success' => true,
            'already_viewed' => $alreadyUserViewed,
            'message' => $alreadyUserViewed
                ? 'আপনি ইতোমধ্যে এই নিউজটি দেখেছেন এবং আপনার ভিউ গণনা হয়েছে। আজ এই নিউজ থেকে আর আয় করতে পারবেন না।'
                : 'অভিনন্দন! আপনার নিউজ ভিউ সফলভাবে গণনা হয়েছে।',
            'current_view' => $currentView,
            'total_view' => $news->fresh()->total_view,
            'earned' => $earned,
        ]);
    }

    public function countReporterIncome(Request $request)
    {
        $validated = $request->validate([
            'news_id' => ['required', 'integer', 'exists:news,id'],
        ]);

        $news = News::findOrFail($validated['news_id']);

        $user = Auth::user();

        $siteSetting = SiteSetting::first();
        $perViewAmount = $siteSetting?->create_news ?? 0;

        // Pay the reporter on every view (guest or logged-in)
        if ($perViewAmount > 0 && $news->created_by) {
            // Skip self-views (reporter viewing their own news)
            $isSelfView = $user && (int) $user->id === (int) $news->created_by;

            if (!$isSelfView) {
                User::where('id', $news->created_by)
                    ->increment('reporter_income', $perViewAmount);
            }
        }

        return response()->noContent();
    }

    // store comment
    public function storeComment(Request $request, News $news)
    {
        $request->validate(['body' => 'required']);
        $news->comments()->create([
            'body' => $request->body,
        ]);

        return redirect()->back()->with('status', 'Comment Added successfully');
    }

    private function distributeGenerationCommission($user, $amount)
    {
        // 10 generation levels
        $levels = [10, 9, 8, 7, 6, 5, 4, 3, 2, 1];

        $currentUser = $user;

        foreach ($levels as $percent) {

            if (!$currentUser->referred_by) {
                break;
            }

            $parent = User::find($currentUser->referred_by);

            if (!$parent) {
                break;
            }

            $commission = ($amount * $percent) / 100;

            // generation commission
            $parent->generation_commission += $commission;

            // marketing wallet
            $parent->marketing_wallet += $commission;

            // total earning
            $parent->total_earning += $commission;

            $parent->save();

            $currentUser = $parent;
        }
    }

    private function processMarketingWallet($user)
    {
        if ($user->marketing_wallet >= 100) {

            $amount = $user->marketing_wallet;

            // 70% main balance
            $balanceAmount = ($amount * 70) / 100;

            // 30% generation
            $generationAmount = ($amount * 30) / 100;

            // add balance
            $user->total_balance += $balanceAmount;

            // remove wallet
            $user->marketing_wallet = 0;

            $user->save();

            // distribute generation
            $this->distributeGenerationCommission(
                $user,
                $generationAmount
            );
        }
    }

    public function pathockDashboard()
    {
        $user = Auth::user();

        return Inertia::render('FrontEnd/Dashboard/PathockDashboard', [
            'role' => $user->role,
            'affiliate_link' => url('/register/pathock?ref=' . $user->ref_id),
            'products' => Product::latest()->get(),
            'stockMoney' => StockMoney::where('user_id', $user->id)
                ->where('status', 'approved')
                ->whereNotNull('amount')
                ->sum('amount'),

            'wallets' => [
                'balance' => $user->total_balance,
                'total_income' => $user->total_earning,
                'daily_return' => $user->daily_return_wallet,
                'gift_wallet' => $user->gift_wallet,
                'marketing_wallet' => $user->marketing_wallet,
                'totalWithdrawn' => $user->total_withdrawn, //(float)
            ],
        ]);
    }

    public function reporterDashboard()
    {
        $user = Auth::user();

        // Count all news created by this reporter
        $totalNews = News::where('created_by', $user->id)->count();

        // Count pending news (status = 0)
        $totalPending = News::where('created_by', $user->id)
            ->where('status', 0)
            ->count();

        // Count published news (status = 1)
        $totalPublished = News::where('created_by', $user->id)
            ->where('status', 1)
            ->count();

        $packages = Package::with(['images', 'items'])
            ->where('status', 1)
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return Inertia::render('FrontEnd/Dashboard/ReporterDashboard', [
            'role' => $user->role,
            'stats' => [
                'total_news' => $totalNews,
                'pending_news' => $totalPending,
                'published_news' => $totalPublished,
                'reporter_income' => $user->reporter_income ?? 0,
                'total_withdraw' => $user->total_withdraw ?? 0,
                'total_balance' => ($user->reporter_income ?? 0) - ($user->total_withdraw ?? 0),
            ],
            'packages' => $packages,
        ]);
    }

    public function motamotDashboard()
    {
        $user = Auth::user();
        $motamots = Motamot::where('user_id', $user->id)->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/MotamotDashboard', [
            'role' => $user->role,
            'motamots' => $motamots,
        ]);
    }

    public function pathockProfile()
    {
        $user = Auth::user();

        $profile = PathockProfile::with([
            'division:id,name,bn_name',
            'district:id,name,bn_name',
            'upazilla:id,name,bn_name',
            'union:id,name,bn_name',
            'cityCorporation:id,name,bn_name',
            'ward:id,name,bn_name',
            'pourashava:id,name,bn_name',
            'pourashavaWard:id,name,bn_name',
        ])->where('user_id', $user->id)->first();

        return Inertia::render('FrontEnd/Dashboard/Pathock/Profile', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'image' => $user->image,
            ],
            'profile' => $profile,
            // IMPORTANT: expose BOTH name and bn_name so Vue can pick.
            'divisions' => Division::select('id', 'name', 'bn_name')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function pathockPayment()
    {
        return Inertia::render('FrontEnd/Dashboard/Pathock/Payment');
    }

    public function pathockProfileUpdate(Request $request)
    {
        $user = Auth::user();

        // ---------- VALIDATION ----------
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:20|unique:users,phone,' . $user->id,

            'division_id' => 'nullable|exists:divisions,id',
            'district_id' => 'nullable|exists:districts,id',
            'upazilla_id' => 'nullable|exists:upazilas,id',
            'union_id' => 'nullable|exists:unions,id',
            'city_corporation_id' => 'nullable|exists:city_corporations,id',
            'ward_id' => 'nullable|exists:wards,id',
            'pourashava_id' => 'nullable|exists:pourashavas,id',
            'pourashava_ward_id' => 'nullable|exists:pourashava_wards,id',

            'village' => 'nullable|string|max:255',
            'occupation' => 'nullable|string|max:255',

            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];

        // Only require password fields if changing password
        if ($request->filled('password') || $request->filled('old_password')) {
            $rules['old_password'] = 'required|string';
            $rules['password'] = 'required|string|min:6|confirmed';
        }

        $validated = $request->validate($rules);

        // ---------- OLD PASSWORD CHECK ----------
        if ($request->filled('password')) {
            if (!Hash::check($request->old_password, $user->password)) {
                return back()->withErrors([
                    'old_password' => 'Old password is incorrect',
                ])->withInput();
            }
        }

        // ---------- LOCATION EXCLUSIVITY ----------
        // district_id is the common parent for all three sub-paths — keep it.
        // Only ONE sub-path (district / city corp / pourashava) may have data.
        $districtId = $validated['district_id'] ?? null;
        $upazillaId = $validated['upazilla_id'] ?? null;
        $unionId = $validated['union_id'] ?? null;
        $cityCorporationId = $validated['city_corporation_id'] ?? null;
        $wardId = $validated['ward_id'] ?? null;
        $pourashavaId = $validated['pourashava_id'] ?? null;
        $pourashavaWardId = $validated['pourashava_ward_id'] ?? null;

        if (!empty($cityCorporationId)) {
            // City corporation path → drop district-path & pourashava-path
            $upazillaId = null;
            $unionId = null;
            $pourashavaId = null;
            $pourashavaWardId = null;
        } elseif (!empty($pourashavaId)) {
            // Pourashava path → drop district-path & city corp path
            $upazillaId = null;
            $unionId = null;
            $cityCorporationId = null;
            $wardId = null;
        } else {
            // District path (or nothing picked) → drop city corp & pourashava
            $cityCorporationId = null;
            $wardId = null;
            $pourashavaId = null;
            $pourashavaWardId = null;
        }

        // Re-normalize dependent fields against their parents
        $upazillaId = $districtId ? $upazillaId : null;
        $unionId = $upazillaId ? $unionId : null;
        $wardId = $cityCorporationId ? $wardId : null;
        $pourashavaWardId = $pourashavaId ? $pourashavaWardId : null;

        // ---------- UPDATE USER ----------
        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('image')) {
            if ($user->image && Storage::disk('public')->exists($user->image)) {
                Storage::disk('public')->delete($user->image);
            }
            $userData['image'] = $request->file('image')->store('images/avatars', 'public');
        }

        $user->update($userData);

        // ---------- UPDATE / CREATE PATHOCK PROFILE ----------
        PathockProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'division_id' => $validated['division_id'] ?? null,
                'district_id' => $districtId,
                'upazilla_id' => $upazillaId,
                'union_id' => $unionId,
                'city_corporation_id' => $cityCorporationId,
                'ward_id' => $wardId,
                'pourashava_id' => $pourashavaId,
                'pourashava_ward_id' => $pourashavaWardId,
                'village' => $validated['village'] ?? null,
                'occupation' => $validated['occupation'] ?? null,
            ]
        );

        return redirect()
            ->back()
            ->with('status', 'Profile updated successfully');
    }

    // motamot profile
    public function motamotProfile()
    {
        $user = Auth::user();

        return Inertia::render('FrontEnd/Dashboard/Motamot/Profile', ['user' => $user]);
    }

    public function motamotProfileUpdate(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'required|unique:users,phone,' . $user->id,
            'password' => 'nullable|confirmed',
            'image' => 'nullable|image',
        ]);

        $data = $request->only(['name', 'email', 'phone']);

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('images/avatars', 'public');
        }

        $user->update($data);

        return redirect()->back()->with('status', 'Profile updated successfully');
    }

    public function editReporter($id)
    {
        $user = User::with(['reporterProfile'])->findOrFail($id);

        return Inertia::render('FrontEnd/Dashboard/Reporter/Profile', [
            'user' => $user,
            'profile' => $user->reporterProfile,
            'bloodGroups' => BloodGroup::select('id', 'name')->orderBy('name')->get(),
            'educations' => Education::select('id', 'name')->orderBy('name')->get(),
            'educationals' => EducationYear::select('id', 'year')->orderBy('year', 'desc')->get(),
            'divisions' => Division::select('id', 'name', 'bn_name')->orderBy('name')->get(),
            'reporterAreas' => ReporterArea::select('id', 'name')->orderBy('name')->get(),
            'reporterTypes' => ReporterType::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function updateReporter(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $profile = ReporterProfile::where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone,' . $user->id],
            'dob' => ['required', 'date'],

            'blood_group' => ['required', 'string', 'exists:blood_groups,name'],

            'father_name' => ['required', 'string', 'max:255'],
            'mother_name' => ['required', 'string', 'max:255'],

            'education' => ['required', 'string', 'max:255'],
            'education_year' => ['required', 'string', 'max:50'],

            'division' => ['nullable', 'integer', 'exists:divisions,id'],
            'district' => ['nullable', 'integer', 'exists:districts,id'],
            'upazila' => ['nullable', 'integer', 'exists:upazilas,id'],
            'union' => ['nullable', 'integer', 'exists:unions,id'],
            'city_corporation' => ['nullable', 'integer', 'exists:city_corporations,id'],
            'ward' => ['nullable', 'integer', 'exists:wards,id'],
            'pourashava' => ['nullable', 'integer', 'exists:pourashavas,id'],
            'pourashava_ward' => ['nullable', 'integer', 'exists:pourashava_wards,id'],

            // Added missing validation for village
            'village' => ['nullable', 'string', 'max:255'],

            'reporter_area' => ['required', 'string', 'max:255'],
            'nid_number' => ['nullable', 'string', 'max:20'],

            'image' => ['nullable', 'image', 'max:2048'],
            'signature' => ['nullable', 'image', 'max:2048'],
            'nid_file' => ['nullable', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],

            'reporter_types' => ['nullable', 'array'],
            'reporter_types.*' => ['integer', 'exists:reporter_types,id'],

            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'password_confirmation' => ['nullable', 'string'],
        ]);

        // ---------- LOCATION EXCLUSIVITY (Restored from store method) ----------
        if (!empty($validated['city_corporation'])) {
            $validated['upazila'] = null;
            $validated['union'] = null;
            $validated['pourashava'] = null;
            $validated['pourashava_ward'] = null;
        } elseif (!empty($validated['pourashava'])) {
            $validated['upazila'] = null;
            $validated['union'] = null;
            $validated['city_corporation'] = null;
            $validated['ward'] = null;
        } else {
            $validated['city_corporation'] = null;
            $validated['ward'] = null;
            $validated['pourashava'] = null;
            $validated['pourashava_ward'] = null;
        }

        // ============ UPDATE USER ============
        $photoPath = $user->image;

        if ($request->hasFile('image')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('image')->store('images/avatars', 'public');
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->image = $photoPath;

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        // ============ FILE UPLOADS ============
        $signaturePath = $profile->signature;
        $nidPath = $profile->nid_file;

        if ($request->hasFile('signature')) {
            if ($signaturePath && Storage::disk('public')->exists($signaturePath)) {
                Storage::disk('public')->delete($signaturePath);
            }
            $signaturePath = $request->file('signature')->store('images/register', 'public');
        }

        if ($request->hasFile('nid_file')) {
            if ($nidPath && Storage::disk('public')->exists($nidPath)) {
                Storage::disk('public')->delete($nidPath);
            }
            $nidPath = $request->file('nid_file')->store('images/register', 'public');
        }

        // ============ UPDATE PROFILE ============
        $profile->update([
            'dob' => $validated['dob'],
            'blood_group' => $validated['blood_group'],
            'father_name' => $validated['father_name'],
            'mother_name' => $validated['mother_name'],
            'education' => $validated['education'],
            'education_year' => $validated['education_year'],
            'division' => $validated['division'] ?? null,
            'district' => $validated['district'] ?? null,
            'upazila' => $validated['upazila'] ?? null,
            'union' => $validated['union'] ?? null,
            'city_corporation' => $validated['city_corporation'] ?? null,
            'ward' => $validated['ward'] ?? null,
            'pourashava' => $validated['pourashava'] ?? null,
            'pourashava_ward' => $validated['pourashava_ward'] ?? null,

            // Added missing village field
            'village' => $validated['village'] ?? null,

            'reporter_area' => $validated['reporter_area'],
            'nid_number' => $validated['nid_number'],
            'signature' => $signaturePath,
            'nid_file' => $nidPath,
            'reporter_types' => !empty($validated['reporter_types'])
                ? implode(',', $validated['reporter_types'])
                : null,
        ]);

        return redirect()->back()->with('status', 'Reporter Profile Updated Successfully');
    }

    public function applicationForm()
    {
        return Inertia::render('FrontEnd/Dashboard/Reporter/Application');
    }
}
