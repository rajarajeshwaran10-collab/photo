<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Booking;
use App\Models\Gallery;

class DashboardController extends Controller
{
    public function getAdminStats(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $totalBookings = Booking::count();
        $revenue = Booking::whereIn('status', ['confirmed', 'completed'])->sum('total_amount');
        $users = User::where('role', 'user')->count();
        $galleryItems = Gallery::count();

        // Standardize output for Frontend
        $recentBookings = Booking::with('user')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->map(function ($booking) {
            return [
            'id' => $booking->id,
            'customerName' => $booking->user ? $booking->user->name : 'Unknown',
            'event' => $booking->package_name,
            'date' => $booking->booking_date,
            'status' => ucfirst($booking->status),
            'amount' => $booking->total_amount
            ];
        });

        return response()->json([
            'totalBookings' => $totalBookings,
            'revenue' => $revenue,
            'users' => $users,
            'galleryItems' => $galleryItems,
            'recentBookings' => $recentBookings
        ]);
    }

    public function getUserStats(Request $request)
    {
        $user = $request->user();

        // Calculate outstanding balance: total amounts - paid amounts
        $totalBilled = $user->bookings()->sum('total_amount');
        $totalPaid = $user->payments()->where('status', 'paid')->sum('amount');
        $outstandingBalance = $totalBilled - $totalPaid;

        $upcomingBookings = $user->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('booking_date', '>=', now()->toDateString())
            ->count();

        $myBookings = $user->bookings()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($booking) {
            return [
            'id' => $booking->id,
            'package' => $booking->package_name,
            'date' => $booking->booking_date,
            'status' => ucfirst($booking->status),
            'amount' => $booking->total_amount
            ];
        });

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'outstandingBalance' => $outstandingBalance,
            'upcomingBookings' => $upcomingBookings,
            'myBookings' => $myBookings
        ]);
    }
}
