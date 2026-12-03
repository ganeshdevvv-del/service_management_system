<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Inventory;
use App\Models\Job;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController
{
    public function index(): View
    {
        $recentActivity = DB::table('activity_logs')
            ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
            ->select('activity_logs.action', 'activity_logs.created_at', 'users.name as user_name')
            ->latest('activity_logs.created_at')
            ->limit(5)
            ->get();

        $recentJobs = DB::table('jobs')
            ->leftJoin('job_status', 'jobs.status', '=', 'job_status.id')
            ->select('jobs.job_id', 'jobs.title', 'jobs.priority', 'jobs.created_at', 'job_status.title as status_title')
            ->latest('jobs.created_at')
            ->limit(5)
            ->get();

        return view('dashboard.admin', [
            'totalUsers' => User::count(),
            'activeUsers' => User::where('status', 1)->count(),
            'totalProducts' => Product::count(),
            'outOfStockProducts' => Product::where('status', 2)->count(),
            'totalJobs' => Job::count(),
            'totalOrders' => PurchaseOrder::count(),
            'unpaidOrders' => PurchaseOrder::where('payment_status', 2)->count(),
            'totalTickets' => Schema::hasTable('tickets') ? DB::table('tickets')->count() : null,
            'lowStockItems' => Inventory::where('quantity', '<=', 5)->count(),
            'recentActivity' => $recentActivity,
            'recentJobs' => $recentJobs,
        ]);
    }
}
