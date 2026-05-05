<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Point of Sale') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row gap-6">
                <!-- Product List -->
                <div class="w-full md:w-2/3">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-bold text-lg mb-4 text-gray-800">Products</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($products as $product)
                                <div class="border rounded-lg p-4 flex flex-col justify-between hover:border-blue-500 cursor-pointer transition-colors"
                                     onclick="addToCart({{ json_encode($product) }})">
                                    <div>
                                        <div class="font-bold text-gray-900">{{ $product->name }}</div>
                                        <div class="text-sm text-gray-500">{{ $product->sku }}</div>
                                    </div>
                                    <div class="flex justify-between items-center mt-4">
                                        <div class="font-bold text-blue-600">${{ number_format($product->price, 2) }}</div>
                                        <div class="text-xs text-gray-400">Stock: {{ $product->stock }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Cart & Checkout -->
                <div class="w-full md:w-1/3">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 sticky top-6">
                        <h3 class="font-bold text-lg mb-4 text-gray-800">Cart</h3>

                        <div id="cart-items" class="mb-4 max-h-96 overflow-y-auto">
                            <!-- JS will populate this -->
                            <p class="text-gray-500 italic">Cart is empty</p>
                        </div>

                        <div class="border-t pt-4">
                            <div class="flex justify-between font-bold text-lg mb-4">
                                <span>Total:</span>
                                <span id="cart-total">$0.00</span>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Payment Amount</label>
                                <input type="number" id="payment-amount" step="0.01" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="0.00">
                            </div>

                            <button onclick="checkout()" id="checkout-btn" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg disabled:opacity-50">
                                Complete Sale
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="success-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center overflow-y-auto h-full w-full">
        <div class="bg-white p-8 rounded-lg shadow-xl max-w-md w-full">
            <h2 class="text-2xl font-bold text-green-600 mb-4 text-center">Sale Completed!</h2>
            <div class="space-y-2 mb-6">
                <div class="flex justify-between"><span>Total:</span> <span id="modal-total" class="font-bold"></span></div>
                <div class="flex justify-between"><span>Payment:</span> <span id="modal-payment" class="font-bold"></span></div>
                <div class="flex justify-between text-xl border-t pt-2"><span>Change:</span> <span id="modal-change" class="font-bold text-blue-600"></span></div>
            </div>
            <button onclick="window.location.reload()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Next Sale
            </button>
        </div>
    </div>

    <script>
        let cart = [];

        function addToCart(product) {
            const existingItem = cart.find(item => item.id === product.id);
            if (existingItem) {
                if (existingItem.quantity < product.stock) {
                    existingItem.quantity++;
                } else {
                    alert('Maximum stock reached');
                }
            } else {
                cart.push({
                    id: product.id,
                    name: product.name,
                    price: parseFloat(product.price),
                    quantity: 1,
                    stock: product.stock
                });
            }
            renderCart();
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.id !== id);
            renderCart();
        }

        function renderCart() {
            const cartContainer = document.getElementById('cart-items');
            const totalContainer = document.getElementById('cart-total');

            if (cart.length === 0) {
                cartContainer.innerHTML = '<p class="text-gray-500 italic">Cart is empty</p>';
                totalContainer.innerText = '$0.00';
                return;
            }

            let html = '';
            let total = 0;

            cart.forEach(item => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                html += `
                    <div class="flex justify-between items-center mb-2 p-2 bg-gray-50 rounded">
                        <div>
                            <div class="font-bold text-sm">${item.name}</div>
                            <div class="text-xs text-gray-500">${item.quantity} x $${item.price.toFixed(2)}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm">$${itemTotal.toFixed(2)}</span>
                            <button onclick="removeFromCart(${item.id})" class="text-red-500 hover:text-red-700 font-bold ml-2">×</button>
                        </div>
                    </div>
                `;
            });

            cartContainer.innerHTML = html;
            totalContainer.innerText = `$${total.toFixed(2)}`;
        }

        async function checkout() {
            if (cart.length === 0) {
                alert('Cart is empty');
                return;
            }

            const paymentAmount = parseFloat(document.getElementById('payment-amount').value);
            const totalAmount = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

            if (isNaN(paymentAmount) || paymentAmount < totalAmount) {
                alert('Invalid or insufficient payment amount');
                return;
            }

            const btn = document.getElementById('checkout-btn');
            btn.disabled = true;
            btn.innerText = 'Processing...';

            try {
                const response = await fetch('{{ route("cashier.pos.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        items: cart,
                        payment_amount: paymentAmount
                    })
                });

                const result = await response.json();

                if (result.success) {
                    document.getElementById('modal-total').innerText = '$' + result.total;
                    document.getElementById('modal-payment').innerText = '$' + paymentAmount.toFixed(2);
                    document.getElementById('modal-change').innerText = '$' + result.change;
                    document.getElementById('success-modal').classList.remove('hidden');
                } else {
                    alert('Error: ' + result.message);
                    btn.disabled = false;
                    btn.innerText = 'Complete Sale';
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred. Please try again.');
                btn.disabled = false;
                btn.innerText = 'Complete Sale';
            }
        }
    </script>
</x-app-layout>
