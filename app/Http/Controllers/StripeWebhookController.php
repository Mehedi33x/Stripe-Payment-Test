<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Payment;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
class StripeWebhookController extends Controller
{
    // public function handle(Request $request)
    // {
    //     $payload = $request->getContent();
    //     $sigHeader = $request->header('Stripe-Signature');
    //     $endpointSecret = config('services.stripe.webhook_secret');
    //     try {
    //         $event = Webhook::constructEvent(
    //             $payload,
    //             $sigHeader,
    //             $endpointSecret
    //         );
    //     } catch (SignatureVerificationException $e) {
    //         return response()->json(['error' => 'Invalid signature'], 400);
    //     }
    //     // Handle event types
    //     switch ($event->type) {
    //         case 'charge.succeeded':
    //             $charge = $event->data->object;
    //             Payment::where('charge_id', $charge->id)
    //                 ->update(['status' => 'paid']);
    //             break;
    //         case 'charge.failed':
    //             $charge = $event->data->object;
    //             Payment::where('charge_id', $charge->id)
    //                 ->update(['status' => 'failed']);
    //             break;
    //     }
    //     return response()->json(['status' => 'success']);
    // }

    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $endpointSecret
            );
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            $payment = Payment::where('id', $session->metadata->payment_id)->first();

            if ($payment) {
                $payment->status = 'paid';
                $payment->charge_id = $session->payment_intent;  // Or charge ID if you have it
                // You might need to fetch full charge details here from Stripe API to get card info
                // For example:
                $stripeCharge = \Stripe\Charge::retrieve($payment->charge_id);

                $payment->transaction_id = $stripeCharge->balance_transaction ?? null;
                $payment->card_id = $stripeCharge->payment_method ?? null;
                $payment->card_last_four = $stripeCharge->payment_method_details->card->last4 ?? null;
                $payment->card_exp_month = $stripeCharge->payment_method_details->card->exp_month ?? null;
                $payment->card_exp_year = $stripeCharge->payment_method_details->card->exp_year ?? null;
                $payment->postal_code = $stripeCharge->billing_details->address->postal_code ?? null;

                $payment->save();
            }
        }


        // You can add more event types handling here

        return response()->json(['status' => 'success']);
    }
}
