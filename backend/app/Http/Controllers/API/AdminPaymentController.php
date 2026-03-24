<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Payment;

class AdminPaymentController extends Controller
{
    /**
     * Get all payments for admin dashboard
     * GET /api/admin/payments
     */
    public function index()
    {
        // Load the related user and booking relationships
        $payments = Payment::with(['user', 'booking'])->orderBy('created_at', 'desc')->get();
        return response()->json($payments);
    }
}
