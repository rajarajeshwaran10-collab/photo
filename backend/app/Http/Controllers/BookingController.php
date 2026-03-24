<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = $request->user()->bookings()->orderBy('created_at', 'desc')->get();
        return response()->json($bookings);
    }

    public function cancel(Request $request, $id)
    {
        $booking = $request->user()->bookings()->find($id);
        
        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (in_array($booking->status, ['completed', 'cancelled'])) {
            return response()->json(['message' => 'Cannot cancel this booking'], 400);
        }

        $booking->update(['status' => 'cancelled']);
        return response()->json(['message' => 'Booking cancelled successfully']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_type' => 'required|string',
            'event_date' => 'required|date',
            'location' => 'required|string',
            'package' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        // Default amount logic for mockup package prices
        $amount = 15000;
        if (str_contains(strtolower($validated['package']), 'wedding')) {
            $amount = 30000;
        }

        $booking = Booking::create([
            'user_id' => $request->user()->id,
            'event_type' => $validated['event_type'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'],
            'package' => $validated['package'],
            'notes' => $validated['notes'] ?? null,
            'total_amount' => $amount,
            'status' => 'pending'
        ]);

        return response()->json([
            'message' => 'Booking submitted successfully',
            'booking' => $booking
        ], 201);
    }
}
