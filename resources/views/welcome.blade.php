<div class="container">
    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:20px;">
        @foreach ($products as $product)
            <div style="border:1px solid #ddd; padding:15px; border-radius:8px;">
                <img src="{{ $product->images[0] ?? 'https://via.placeholder.com/300' }}"
                    style="width:100%; height:200px; object-fit:cover;">
                <h3>{{ $product->name }}</h3>
                <p>{{ $product->description }}</p>
                <p>
                    <strong>
                        ${{ number_format($product->price, 2) }} 
                    </strong>
                </p>
                <form method="POST" action="{{ route('stripe.checkout') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="amount" value="{{ $product->price }}">
                    <input type="hidden" name="currency" value="{{ $product->currency }}">
                    <button type="submit">Buy Now</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
