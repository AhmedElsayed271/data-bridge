<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Activity_log;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth('user')->user();

        $stats = [
            'users' => $user->has_permission('read-users') ? User::count() : null,
            'categories' => $user->has_permission('read-categories') ? Category::count() : null,
            'roles' => $user->has_permission('read-roles') ? Role::count() : null,
            'activityToday' => $user->has_permission('read-users') ? Activity_log::whereDate('created_at', today())->count() : null,
            'incompleteProducts' => $user->has_permission('read-products')
                ? Product::with('translations')->get()->filter(fn ($product) => !$product->isComplete())->count()
                : null,
        ];

        // Registrations per day for the last 7 days (chart on the home page).
        $activity = collect();
        if ($user->has_permission('read-users')) {
            $from = today()->subDays(6);
            $counts = User::where('created_at', '>=', $from)
                ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw('DATE(created_at)'))
                ->pluck('total', 'day');

            $activity = collect(range(0, 6))->map(function ($offset) use ($from, $counts) {
                $date = $from->copy()->addDays($offset);

                return [
                    'label' => $date->translatedFormat('D'),
                    'total' => (int) ($counts[$date->toDateString()] ?? 0),
                ];
            });
        }

        $latestUsers = $user->has_permission('read-users')
            ? User::with('roles')->latest()->take(5)->get()
            : collect();

        return view('Dashboard.home', compact('stats', 'activity', 'latestUsers'));
    }
}
