<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Models\VoucherBatch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResellerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $reseller = Reseller::with(['wallet', 'transactions' => fn ($q) => $q->latest()->limit(20)])
            ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('user_id', $user->id))
            ->first();

        $batches = collect();
        if ($reseller) {
            $batches = VoucherBatch::with('package')
                ->where('reseller_id', $reseller->id)
                ->withCount([
                    'vouchers',
                    'vouchers as available_count' => fn ($q) => $q->where('status', 'AVAILABLE'),
                    'vouchers as sold_count' => fn ($q) => $q->whereIn('status', ['SOLD', 'ACTIVE', 'EXPIRED', 'EXHAUSTED']),
                ])
                ->latest()
                ->get();
        }

        return view('reseller.dashboard', compact('reseller', 'batches'));
    }
}
