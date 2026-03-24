<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Booking;
use Razorpay\Api\Api;
use Exception;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Get payments for the authenticated user
     * GET /api/user/payments
     */
    public function index(Request $request)
    {
        $payments = $request->user()->payments()->with('booking')->orderBy('created_at', 'desc')->get();
        return response()->json($payments);
    }

    /**
     * Create a new Razorpay order
     * POST /api/payment/create-order
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric',
            'booking_id' => 'required|exists:bookings,id'
        ]);

        $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

        try {
            $orderData = [
                'receipt'         => 'rcptid_' . uniqid(),
                'amount'          => $request->amount * 100, // Amount in paise
                'currency'        => 'INR',
                'payment_capture' => 1 // auto capture
            ];

            $razorpayOrder = $api->order->create($orderData);

            return response()->json([
                'success' => true,
                'order_id' => $razorpayOrder['id'],
                'amount' => $orderData['amount'],
                'currency' => 'INR',
                'booking_id' => $request->booking_id
            ]);

        } catch (Exception $e) {
            Log::error('Razorpay Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error creating Razorpay order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify the Razorpay payment signature
     * POST /api/payment/verify
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'booking_id' => 'required|exists:bookings,id',
            'amount' => 'required|numeric'
        ]);

        try {
            $secret = env('RAZORPAY_SECRET');
            
            // Manually verify signature to prevent SDK mismatch errors
            $generated_signature = hash_hmac(
                'sha256', 
                $request->razorpay_order_id . '|' . $request->razorpay_payment_id, 
                $secret
            );

            if ($generated_signature !== $request->razorpay_signature) {
                throw new Exception("Invalid signature");
            }

            // Payment verified, save to database
            $payment = Payment::create([
                'user_id' => $request->user()->id,
                'booking_id' => $request->booking_id,
                'amount' => $request->amount,
                'payment_method' => 'razorpay',
                'transaction_id' => $request->razorpay_payment_id,
                'order_id' => $request->razorpay_order_id,
                'status' => 'successful'
            ]);

            // Update booking status
            $booking = Booking::find($request->booking_id);
            if ($booking) {
                $booking->status = 'confirmed';
                $booking->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment successful and verified',
                'payment' => $payment
            ]);

        } catch (Exception $e) {
            Log::error('Razorpay Signature Verification Error: ' . $e->getMessage());
            
            // Record failed payment
            Payment::create([
                'user_id' => $request->user()->id,
                'booking_id' => $request->booking_id,
                'amount' => $request->amount,
                'payment_method' => 'razorpay',
                'transaction_id' => $request->razorpay_payment_id ?? null,
                'order_id' => $request->razorpay_order_id ?? null,
                'status' => 'failed'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed'
            ], 400);
        }
    }
}
