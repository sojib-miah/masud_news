<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class PublishedNewsController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $role = $request->query('role');
        $userId = $request->query('user_id');

        $query = News::query()
            ->select([
                'id',
                'title',
                'slug',
                'image',
                'category_id',
                'subcategory_id',
                'division_name',
                'published_by',
                'status',
                'published_at',
                'created_at',
            ])
            ->whereNotNull('published_by')
            ->with([
                'publisher:id,name,email',
                'publisher.roles:id,name',
                'categories:id,name',
                'subcategories:id,name',
            ])
            ->latest('published_at');

        // Date filters use published_at
        if ($from) {
            $query->whereDate('published_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('published_at', '<=', $to);
        }

        // Role filter
        if ($role) {
            $query->whereHas('publisher.roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        // Specific user filter
        if ($userId) {
            $query->where('published_by', $userId);
        }

        $news = $query->paginate(15)->withQueryString();

        $roles = Role::orderBy('name')->get(['id', 'name']);

        $usersWithRoles = User::query()
            ->select('id', 'name')
            ->whereHas('roles')
            ->with('roles:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'roles' => $u->roles->pluck('name')->implode(', '),
            ]);

        return Inertia::render('Admin/PublishedNews/Index', [
            'news' => $news,
            'roles' => $roles,
            'users' => $usersWithRoles,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'role' => $role,
                'user_id' => $userId,
            ],
        ]);
    }
}
