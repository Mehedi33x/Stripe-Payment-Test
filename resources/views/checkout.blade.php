<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Stripe Checkout</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Stripe -->
    <script src="https://js.stripe.com/v3/"></script>

    <style>
        body {
            background: #f4f6f9;
        }

        .checkout-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .checkout-title {
            font-weight: 600;
            font-size: 1.4rem;
        }

        #card-element {
            padding: 12px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            background: #fff;
        }

        #card-element.StripeElement--focus {
            border-color: #0d6efd;
        }

        .pay-btn {
            font-size: 1.1rem;
            padding: 10px;
            border-radius: 6px;
        }

        .success-box {
            color: #0f5132;
            background: #d1e7dd;
            border: 1px solid #badbcc;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card checkout-card">
                <div class="card-body p-4">

                    <h4 class="text-center checkout-title mb-4">
                        Secure Checkout
                    </h4>

                    @if (session('success'))
                        <div class="success-box">
                            {{ session('success') }}
                        </div>
                    @endif

                    <form id="checkout-form" method="POST" action="{{ url('/stripe/create-charge') }}">
                        @csrf

                        <input type="hidden" name="stripeToken" id="stripe-token-id">

                        <!-- Amount -->
                        <div class="mb-3">
                            <label class="form-label">Amount</label>
                            <input type="number" name="amount" id="amount" class="form-control"
                                placeholder="Enter amount" required>
                        </div>

                        <!-- Card -->
                        <div class="mb-4">
                            <label class="form-label">Card Details</label>
                            <div id="card-element"></div>
                        </div>

                        <button id="pay-btn" type="button" class="btn btn-success w-100 pay-btn"
                            onclick="createToken()">
                            Pay Now
                        </button>
                    </form>

                    <p class="text-center text-muted mt-3" style="font-size: 0.9rem;">
                        🔒 Payments are secured by Stripe
                    </p>

                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const stripe = Stripe('{{ config('services.stripe.key') }}');
            const elements = stripe.elements();

            const card = elements.create('card', {
                style: {
                    base: {
                        fontSize: '16px',
                        color: '#32325d',
                        '::placeholder': {
                            color: '#a0aec0',
                        },
                    },
                }
            });

            card.mount('#card-element');

            window.createToken = function() {
                const btn = document.getElementById("pay-btn");
                btn.disabled = true;
                btn.innerText = "Processing...";

                const amount = document.getElementById("amount").value;

                if (!amount || amount <= 0) {
                    alert("Please enter a valid amount");
                    btn.disabled = false;
                    btn.innerText = "Pay Now";
                    return;
                }

                stripe.createToken(card).then(function(result) {
                    if (result.error) {
                        alert(result.error.message);
                        btn.disabled = false;
                        btn.innerText = "Pay Now";
                    } else {
                        document.getElementById("stripe-token-id").value = result.token.id;
                        document.getElementById("checkout-form").submit();
                    }
                });
            };
        });
    </script>

</body>

</html>
