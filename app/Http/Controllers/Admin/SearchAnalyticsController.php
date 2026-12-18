<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SearchAnalyticsController extends Controller
{
    public function index(): View
    {
        $hasTable = Schema::hasTable('search_histories');

        $totalSearches = $hasTable ? DB::table('search_histories')->count() : 0;
        $uniqueKeywords = $hasTable
            ? DB::table('search_histories')->distinct()->count('keyword')
            : 0;

        $topKeywords = $hasTable
            ? DB::table('search_histories')
                ->selectRaw('keyword, COUNT(*) as search_count, AVG(results_count) as avg_results, MAX(created_at) as last_searched_at')
                ->groupBy('keyword')
                ->orderByDesc('search_count')
                ->limit(20)
                ->get()
            : collect();

        $zeroResultKeywords = $hasTable
            ? DB::table('search_histories')
                ->where('results_count', 0)
                ->selectRaw('keyword, COUNT(*) as search_count, MAX(created_at) as last_searched_at')
                ->groupBy('keyword')
                ->orderByDesc('search_count')
                ->limit(15)
                ->get()
            : collect();

        return view('admin.search-analytics.index', [
            'totalSearches' => $totalSearches,
            'uniqueKeywords' => $uniqueKeywords,
            'topKeywords' => $topKeywords,
            'zeroResultKeywords' => $zeroResultKeywords,
        ]);
    }
}
