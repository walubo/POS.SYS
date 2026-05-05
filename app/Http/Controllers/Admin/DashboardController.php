<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $totalSalesCount = Sale::count();
        $totalRevenue = Sale::sum('total_amount');
        $totalProducts = Product::count();
        $totalUsers = User::count();

        $recentSales = Sale::with('user')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalSalesCount',
            'totalRevenue',
            'totalProducts',
            'totalUsers',
            'recentSales'
        ));
    }
}
