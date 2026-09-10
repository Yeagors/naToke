<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'balance' => (float) $user->balance,
            'recent_transactions' => $user->transactions()->take(5)->get(),
        ];

        if (! $user->isAdmin()) {
            // Все активные аренды водителя для «экрана водителя» (их может быть > 1).
            $stats['active_rentals'] = $user->rentals()
                ->whereIn('status', ['open', 'paused'])
                ->with(['car', 'tariff', 'batteries'])
                ->latest('id')
                ->get();
        }

        if ($user->isAdmin()) {
            // Балансы собственников не входят в общую сумму балансов (это доли, а не долг водителей).
            $ownerLogins = collect(config('owners.shares', []))->pluck('login')->filter()->all();

            $stats['users_count'] = User::count();
            $stats['cars_count'] = Car::count();
            $stats['transactions_count'] = Transaction::count();
            $stats['total_balance'] = (float) User::whereNotIn('login', $ownerLogins)->sum('balance');
            $stats['total_fleet_balance'] = (float) Car::sum('balance');
            $stats['latest_users'] = User::latest()->take(5)->get();
        }

        return view('dashboard', compact('stats'));
    }
}
