<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    /**
     * GET /api/user/payments
     * Get payments for the authenticated user
     */
    public function index(Request $request)
    {
        $payments = $request->user()
            ->payments()
            ->with('booking')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($p) => $this->formatPayment($p));

        return response()->json($payments);
    }

    /**
     * POST /api/payment/create-order
     * Create a Razorpay order
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'amount'     => 'required|numeric|min:1',
            'booking_id' => 'required|exists:bookings,id',
        ]);

        // Verify the booking belongs to the user
        $booking = Booking::where('id', $request->booking_id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if ($booking->status === 'cancelled') {
            return response()->json(['message' => 'Cannot pay for a cancelled booking'], 400);
        }

        try {
            $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

            $amountInPaise = (int) ($request->amount * 100);

            $orderData = [
                'receipt'         => 'rcpt_' . $booking->id . '_' . time(),
                'amount'          => $amountInPaise,
                'currency'        => 'INR',
                'payment_capture' => 1,
                'notes'           => [
                    'booking_id' => $booking->id,
                    'user_id'    => $request->user()->id,
                    'event_type' => $booking->event_type,
                ],
            ];

            $razorpayOrder = $api->order->create($orderData);

            return response()->json([
                'success'    => true,
                'order_id'   => $razorpayOrder['id'],
                'amount'     => $amountInPaise,
                'currency'   => 'INR',
                'booking_id' => $request->booking_id,
                'key'        => env('RAZORPAY_KEY'),
            ]);

        } catch (Exception $e) {
            Log::error('Razorpay Order Creation Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error creating payment order. Please try again.',
            ], 500);
        }
    }

    /**
     * POST /api/payment/verify
     * Verify Razorpay payment signature and record payment
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_order_id'   => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature'  => 'required|string',
            'booking_id'          => 'required|exists:bookings,id',
            'amount'              => 'required|numeric|min:1',
        ]);

        try {
            $secret = env('RAZORPAY_SECRET');

            // Verify signature
            $generatedSignature = hash_hmac(
                'sha256',
                $request->razorpay_order_id . '|' . $request->razorpay_payment_id,
                $secret
            );

            if ($generatedSignature !== $request->razorpay_signature) {
                throw new Exception('Payment signature verification failed');
            }

            // Record successful payment
            $payment = Payment::create([
                'user_id'        => $request->user()->id,
                'booking_id'     => $request->booking_id,
                'amount'         => $request->amount,
                'payment_method' => 'razorpay',
                'transaction_id' => $request->razorpay_payment_id,
                'order_id'       => $request->razorpay_order_id,
                'status'         => 'successful',
            ]);

            // Update booking status to confirmed
            $booking = Booking::find($request->booking_id);
            if ($booking) {
                $booking->update(['status' => 'confirmed']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully! Booking is now confirmed.',
                'payment' => $this->formatPayment($payment->load('booking')),
            ]);

        } catch (Exception $e) {
            Log::error('Razorpay Verification Error: ' . $e->getMessage());

            // Record failed payment attempt
            Payment::create([
                'user_id'        => $request->user()->id,
                'booking_id'     => $request->booking_id,
                'amount'         => $request->amount,
                'payment_method' => 'razorpay',
                'transaction_id' => $request->razorpay_payment_id ?? null,
                'order_id'       => $request->razorpay_order_id ?? null,
                'status'         => 'failed',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
            ], 400);
        }
    }

    private function formatPayment(Payment $payment): array
    {
        return [
            'id'             => $payment->id,
            'booking_id'     => $payment->booking_id,
            'amount'         => $payment->amount,
            'payment_method' => $payment->payment_method,
            'transaction_id' => $payment->transaction_id,
            'order_id'       => $payment->order_id,
            'status'         => $payment->status,
            'created_at'     => $payment->created_at,
            'booking'        => $payment->booking ? [
                'id'         => $payment->booking->id,
                'event_type' => $payment->booking->event_type,
                'event_date' => $payment->booking->event_date,
                'package'    => $payment->booking->package,
                'status'     => $payment->booking->status,
            ] : null,
        ];
    }
}