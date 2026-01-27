<?php
namespace App\Http\Controllers;
use Stripe;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
class StripeController extends Controller
{
    public function index()
    {
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
        $products = \Stripe\Product::all();
        foreach ($products->data as &$product) {
            $price = \Stripe\Price::retrieve($product->default_price);
            $product->price = $price->unit_amount / 100;
            $product->currency = $price->currency;
        }
        return view('welcome', compact('products'));
    }
    public function createCheckoutSession(Request $request)
    {
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
        $payment = Payment::create([
            'product_id' => $request->product_id,
            'amount' => $request->amount,
            'currency' => $request->currency,
            'status' => 'pending',
        ]);
        Log::info('Payment created for checkout', ['payment_id' => $payment->id]);
        $session = \Stripe\Checkout\Session::create([
            'mode' => 'payment',
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => $request->currency,
                        'product_data' => [
                            'name' => 'Product #' . $request->product_id,
                        ],
                        'unit_amount' => (int) ($request->amount * 100),
                    ],
                    'quantity' => 1,
                ]
            ],
            'metadata' => [
                'product_id' => $request->product_id,
                'amount' => $request->amount,
                'payment_id' => $payment->id, 
            ],
            'success_url' => route('stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('stripe.cancel'),
        ]);
        $payment->update([
            'stripe_session_id' => $session->id,
        ]);
        Log::info('Checkout session created', [
            'payment_id' => $payment->id,
            'session_id' => $session->id,
        ]);
        return redirect($session->url);
    }
    public function handleSuccess(Request $request)
    {
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
        try {
            $session = \Stripe\Checkout\Session::retrieve($request->session_id);
            if ($session->payment_status === 'paid') {
                $payment = Payment::where('stripe_session_id', $session->id)->first();
                if ($payment) {
                    Log::info('Payment verified on success page', ['payment_id' => $payment->id]);
                    return redirect()->route('home.index')->with('success', 'Payment successful!');
                }
            }
        } catch (\Exception $e) {
            Log::error('Error retrieving session', ['error' => $e->getMessage()]);
        }
        return redirect()->route('home.index')->with('error', 'Payment verification failed');
    }
    public function handleCancel()
    {
        return redirect()->route('home.index')->with('warning', 'Payment cancelled');
    }
}
