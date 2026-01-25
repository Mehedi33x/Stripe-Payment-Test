<?php
namespace App\Http\Controllers;
use Stripe;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
class StripeController extends Controller
{
    // public function index()
    // {
    //     $products = Http::get('https://api.escuelajs.co/api/v1/products')->json();
    //     // dd($products);
    //     return view('welcome', compact('products'));
    // }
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
        // dd($request->all());
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
        $payment = Payment::create([
            'product_id' => $request->product_id,
            'amount' => $request->amount,
            'currency' => $request->currency,
            'status' => 'pending',
        ]);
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
                'payment_id' => $payment->id,
            ],
            'success_url' => route('home.index'),
            'cancel_url' => route('stripe.cancel'),
        ]);
        $payment->update([
            'stripe_session_id' => $session->id,
        ]);
        return redirect($session->url);
    }
}
