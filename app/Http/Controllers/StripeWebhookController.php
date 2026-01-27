<?php
namespace App\Http\Controllers;
use Stripe\Stripe;
use Stripe\Webhook;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('Webhook received', [
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');
        if (!$endpointSecret) {
            Log::error('Webhook secret not configured');
            return response()->json(['error' => 'Webhook secret missing'], 500);
        }
        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
            Log::info('Webhook verified', ['type' => $event->type]);
        } catch (SignatureVerificationException $e) {
            Log::error('Signature verification failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid signature'], 403);
        } catch (\Exception $e) {
            Log::error('Webhook error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid payload'], 400);
        }
        match ($event->type) {
            'checkout.session.completed' => $this->handleCheckoutSessionCompleted($event->data->object),
            'charge.succeeded' => $this->handleChargeSucceeded($event->data->object),
            'charge.updated' => Log::info('Charge updated', ['charge_id' => $event->data->object->id]),
            default => Log::info('Unhandled event type', ['type' => $event->type]),
        };
        return response()->json(['status' => 'success']);
    }
    private function handleChargeSucceeded($charge)
    {
        Log::info('Processing charge.succeeded', ['charge_id' => $charge->id]);
        try {
            $payment = Payment::where('charge_id', $charge->id)->first();
            if ($payment) {
                Log::info('Found payment by charge_id', ['payment_id' => $payment->id]);
                if ($payment->status !== 'paid') {
                    $payment->update(['status' => 'paid']);
                    Log::info(' Payment marked as paid', ['payment_id' => $payment->id]);
                }
                return;
            }
            if ($charge->payment_intent) {
                Log::info('Looking for payment by payment_intent', ['payment_intent' => $charge->payment_intent]);
                Stripe::setApiKey(config('services.stripe.secret'));
                $paymentIntent = \Stripe\PaymentIntent::retrieve($charge->payment_intent);
                $sessions = \Stripe\Checkout\Session::all(['payment_intent' => $charge->payment_intent]);
                if (!empty($sessions->data)) {
                    $session = $sessions->data[0];
                    Log::info('Found session', ['session_id' => $session->id]);
                    $payment = Payment::where('stripe_session_id', $session->id)->first();
                    if ($payment) {
                        Log::info('Found payment by session_id', ['payment_id' => $payment->id]);
                        $updateData = [
                            'status' => 'paid',
                            'charge_id' => $charge->id,
                            'transaction_id' => $charge->payment_intent,
                        ];
                        if ($charge->payment_method_details && $charge->payment_method_details->card) {
                            $updateData['card_last_four'] = $charge->payment_method_details->card->last4 ?? null;
                            $updateData['card_exp_month'] = $charge->payment_method_details->card->exp_month ?? null;
                            $updateData['card_exp_year'] = $charge->payment_method_details->card->exp_year ?? null;
                        }
                        $payment->update($updateData);
                        Log::info(' Payment updated via charge.succeeded', ['payment_id' => $payment->id]);
                        return;
                    }
                }
            }
            Log::warning(' Payment not found for charge', ['charge_id' => $charge->id]);
        } catch (\Exception $e) {
            Log::error('Error handling charge.succeeded', [
                'error' => $e->getMessage(),
                'charge_id' => $charge->id,
            ]);
        }
    }
    private function handleCheckoutSessionCompleted($session)
    {
        Stripe::setApiKey(config('services.stripe.secret'));
        try {
            Log::info('Processing checkout.session.completed', ['session_id' => $session->id]);
            $paymentId = $session->metadata->payment_id ?? null;
            $payment = $paymentId ? Payment::find($paymentId) : null;
            if (!$payment) {
                $payment = Payment::where('stripe_session_id', $session->id)->first();
            }
            if (!$payment) {
                Log::error('Payment not found', [
                    'session_id' => $session->id,
                    'payment_id' => $paymentId,
                ]);
                return;
            }
            Log::info('Found payment', ['payment_id' => $payment->id, 'status' => $payment->status]);
            if ($payment->status === 'paid') {
                Log::warning('Payment already processed', ['payment_id' => $payment->id]);
                return;
            }
            $paymentIntent = \Stripe\PaymentIntent::retrieve($session->payment_intent);
            $updateData = [
                'status' => 'paid',
                'stripe_session_id' => $session->id,
                'transaction_id' => $paymentIntent->id,
                'charge_id' => $paymentIntent->latest_charge ?? null,
            ];
            if ($paymentIntent->latest_charge) {
                $charge = \Stripe\Charge::retrieve($paymentIntent->latest_charge);
                $updateData['card_id'] = $charge->payment_method ?? null;
                if ($charge->payment_method_details && $charge->payment_method_details->card) {
                    $updateData['card_last_four'] = $charge->payment_method_details->card->last4 ?? null;
                    $updateData['card_exp_month'] = $charge->payment_method_details->card->exp_month ?? null;
                    $updateData['card_exp_year'] = $charge->payment_method_details->card->exp_year ?? null;
                }
                if ($charge->billing_details && $charge->billing_details->address) {
                    $updateData['postal_code'] = $charge->billing_details->address->postal_code ?? null;
                }
            }
            $payment->update($updateData);
            Log::info(' Payment updated successfully', ['payment_id' => $payment->id]);
        } catch (\Exception $e) {
            Log::error('Error handling checkout session', [
                'error' => $e->getMessage(),
                'session_id' => $session->id ?? null,
            ]);
        }
    }
}
