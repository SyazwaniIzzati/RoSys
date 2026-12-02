<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Flowers;
use App\Models\CustomisationOption;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));
        $filter = $request->query('status', 'all');

        // Flower stock
        $flowerQuery = Flowers::query()
            ->orderBy('flower_name');

        // Physical customisation material stock
        $optionQuery = CustomisationOption::query()
            ->whereNotIn('option_type', [
                'theme_colour',
                'bouquet_style',
            ])
            ->orderBy('option_type')
            ->orderBy('option_name');

        // Search flowers and customisation materials
        if ($search !== '') {
            $flowerQuery->where(
                'flower_name',
                'like',
                "%{$search}%"
            );

            $optionQuery->where(function ($query) use ($search) {
                $query->where(
                    'option_name',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'option_type',
                    'like',
                    "%{$search}%"
                );
            });
        }

        // Filter stock status
        if ($filter === 'low') {
            $flowerQuery->whereBetween('stock_quantity', [1, 5]);
            $optionQuery->whereBetween('stock_quantity', [1, 5]);
        } elseif ($filter === 'out') {
            $flowerQuery->where('stock_quantity', 0);
            $optionQuery->where('stock_quantity', 0);
        } elseif ($filter === 'in') {
            $flowerQuery->where('stock_quantity', '>', 5);
            $optionQuery->where('stock_quantity', '>', 5);
        }

        $flowers = $flowerQuery->paginate(10, ['*'], 'flowers_page')
            ->withQueryString();

        $customisationOptions = $optionQuery
            ->paginate(10, ['*'], 'materials_page')
            ->withQueryString();

        // Dashboard totals use all stock records,
        // regardless of the selected search or filter.
        $allFlowers = Flowers::all();

        $allOptions = CustomisationOption::query()
            ->whereNotIn('option_type', [
                'theme_colour',
                'bouquet_style',
            ])
            ->get();

        $totalItems = $allFlowers->count()
            + $allOptions->count();

        $lowStockCount = $allFlowers->concat($allOptions)
            ->filter(function ($item) {
                return $item->stock_quantity > 0
                    && $item->stock_quantity <= 5;
            })
            ->count();

        $outOfStockCount = $allFlowers->concat($allOptions)
            ->filter(function ($item) {
                return $item->stock_quantity <= 0;
            })
            ->count();

        $totalUnits = $allFlowers->sum('stock_quantity')
            + $allOptions->sum('stock_quantity');

        return view('admin.stock.index', compact(
            'flowers',
            'customisationOptions',
            'search',
            'filter',
            'totalItems',
            'lowStockCount',
            'outOfStockCount',
            'totalUnits'
        ));
    }
}
