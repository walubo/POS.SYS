<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class POSController extends Controller
{
    public function index()
    {
        $products = Product::where('stock', '>', 0)->get();
        return view('cashier.pos', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_amount' => 'required|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $totalAmount = 0;
                $saleItems = [];

                foreach ($request->items as $itemData) {
                    $product = Product::findOrFail($itemData['id']);

                    if ($product->stock < $itemData['quantity']) {
                        throw new \Exception("Insufficient stock for {$product->name}");
                    }

                    $itemTotal = $product->price * $itemData['quantity'];
                    $totalAmount += $itemTotal;

                    $saleItems[] = [
                        'product_id' => $product->id,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $product->price,
                        'total_price' => $itemTotal,
                    ];

                    // Deduct stock
                    $product->decrement('stock', $itemData['quantity']);
                }

                if ($request->payment_amount < $totalAmount) {
                    throw new \Exception("Insufficient payment amount.");
                }

                $changeAmount = $request->payment_amount - $totalAmount;

                $sale = Sale::create([
                    'user_id' => auth()->id(),
                    'total_amount' => $totalAmount,
                    'payment_amount' => $request->payment_amount,
                    'change_amount' => $changeAmount,
                ]);

                foreach ($saleItems as $saleItem) {
                    $saleItem['sale_id'] = $sale->id;
                    SaleItem::create($saleItem);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Sale completed successfully!',
                    'sale_id' => $sale->id,
                    'total' => number_format($totalAmount, 2),
                    'change' => number_format($changeAmount, 2)
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
}
