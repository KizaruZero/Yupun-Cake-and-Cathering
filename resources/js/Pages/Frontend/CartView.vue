<template>
    <GuestLayout>
        <div
            class="min-h-screen bg-gradient-to-br from-orange-50 via-white to-orange-100"
        >
            <div
                class="absolute inset-10 overflow-hidden"
                style="pointer-events: none"
            >
                <div
                    class="absolute top-20 left-10 w-72 h-72 bg-orange-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-blob"
                    style="pointer-events: none"
                ></div>
                <div
                    class="absolute top-40 right-10 w-72 h-72 bg-yellow-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-blob animation-delay-2000"
                    style="pointer-events: none"
                ></div>
                <div
                    class="absolute bottom-10 left-1/2 w-72 h-72 bg-pink-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-blob animation-delay-4000"
                    style="pointer-events: none"
                ></div>
            </div>
            <!-- Hero Section -->
            <div
                class="relative overflow-hidden bg-gradient-to-r from-orange-500 to-orange-600 h-48"
            >
                <div
                    class="absolute inset-0 bg-white/10 backdrop-blur-sm"
                ></div>
                <div
                    class="container mx-auto px-4 h-full flex items-center justify-between relative"
                    v-motion
                    :initial="{ opacity: 0, y: 50 }"
                    :enter="{ opacity: 1, y: 0 }"
                >
                    <h1 class="text-4xl font-bold text-white tracking-tight">
                        Your Catering Cart
                    </h1>
                    <div class="text-white/80">
                        <p class="text-sm">Delivering Happiness</p>
                        <p class="text-lg font-semibold">to Your Events</p>
                    </div>
                </div>

                <!-- Decorative elements -->
                <div class="absolute -bottom-6 left-0 right-0">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 1440 120"
                    >
                        <path
                            fill="white"
                            d="M0,64L80,69.3C160,75,320,85,480,80C640,75,800,53,960,48C1120,43,1280,53,1360,58.7L1440,64L1440,120L1360,120C1280,120,1120,120,960,120C800,120,640,120,480,120C320,120,160,120,80,120L0,120Z"
                        ></path>
                    </svg>
                </div>
            </div>

            <div class="container mx-auto px-4 py-8">
                <!-- Empty State -->
                <div
                    v-if="!cart || Object.keys(cart).length === 0"
                    class="text-center py-16"
                    v-motion
                    :initial="{ opacity: 0, scale: 0.9 }"
                    :enter="{ opacity: 1, scale: 1 }"
                >
                    <div class="w-24 h-24 mx-auto mb-6 text-orange-400">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                            />
                        </svg>
                    </div>
                    <p class="text-2xl text-gray-600 font-medium mb-8">
                        Your Cart is Empty
                    </p>
                    <Link
                        href="/menu"
                        class="px-8 py-4 bg-gradient-to-r from-yellow-500 to-orange-500 text-white rounded-full font-medium transform transition-all duration-300 hover:scale-105 hover:shadow-lg hover:bg-orange-50"
                    >
                        Start Ordering
                    </Link>
                </div>

                <!-- Cart Items -->
                <div v-else class="space-y-6">
                    <!-- Cart Items Container -->
                    <div
                        class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl p-6 border border-orange-100"
                    >
                        <div
                            v-for="(item, id) in cart"
                            :key="id"
                            class="group relative flex items-center gap-6 py-6 first:pt-0 last:pb-0 border-b border-orange-100 last:border-0"
                            v-motion
                            :initial="{ opacity: 0, x: -20 }"
                            :enter="{ opacity: 1, x: 0 }"
                        >
                            <!-- Image -->
                            <div
                                class="relative w-24 h-24 rounded-xl overflow-hidden group-hover:scale-105 transition-transform duration-300"
                            >
                                <img
                                    :src="`${item.image}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent"
                                ></div>
                            </div>

                            <!-- Details -->
                            <div class="flex-1">
                                <h2
                                    class="text-xl font-semibold text-gray-800 group-hover:text-orange-500 transition-colors"
                                >
                                    {{ item.name }}
                                </h2>
                                <p class="text-orange-600 font-medium">
                                    {{ formatCurrency(item.price) }}
                                </p>
                            </div>

                            <!-- Quantity Controls -->
                            <div
                                class="flex items-center gap-3 bg-orange-50 rounded-full px-4 py-2"
                            >
                                <button
                                    @click="
                                        confirmUpdateCart(id, item.quantity - 1)
                                    "
                                    class="text-orange-500 hover:text-orange-700 transition-colors"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="h-5 w-5"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                                <span
                                    class="text-gray-800 font-semibold w-8 text-center"
                                    >{{ item.quantity }}</span
                                >
                                <button
                                    @click="
                                        confirmUpdateCart(id, item.quantity + 1)
                                    "
                                    class="text-orange-500 hover:text-orange-700 transition-colors"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="h-5 w-5"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </div>

                            <!-- Remove Button -->
                            <button
                                @click="confirmRemoveFromCart(id)"
                                class="text-gray-400 hover:text-red-500 transition-colors"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-6 w-6"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Order Details -->
                    <div
                        class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl p-6 border border-orange-100"
                    >
                        <h3 class="text-xl font-semibold text-gray-800 mb-6">
                            Order Details
                        </h3>

                        <!-- Payment Method -->
                        <div class="space-y-4">
                            <!-- <div>
                                <label
                                    for="payment_method"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Payment Method
                                </label>
                                <select
                                    v-model="payment_method"
                                    id="payment_method"
                                    class="w-full px-4 py-2.5 rounded-xl border border-orange-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all duration-300 bg-white/50 backdrop-blur-sm"
                                >
                                    <option value="credit_card">
                                        Credit Card
                                    </option>
                                    <option value="bank_transfer">
                                        Bank Transfer
                                    </option>
                                    <option value="cash_on_delivery">
                                        Cash on Delivery
                                    </option>
                                </select>
                            </div> -->
                            <!-- Payment Method Info -->
                            <div
                                class="bg-blue-50 border border-blue-200 rounded-xl p-4"
                            >
                                <div class="flex items-center mb-2">
                                    <svg
                                        class="h-5 w-5 text-blue-500 mr-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                        ></path>
                                    </svg>
                                    <h4
                                        class="text-sm font-medium text-blue-800"
                                    >
                                        Secure Payment with Midtrans
                                    </h4>
                                </div>
                                <p class="text-sm text-blue-700 mb-2">
                                    Your payment will be processed securely
                                    through Midtrans. Available payment methods:
                                </p>
                                <div
                                    class="grid grid-cols-2 gap-2 text-xs text-blue-600"
                                >
                                    <div>• Credit/Debit Cards</div>
                                    <div>• Bank Transfer</div>
                                    <div>• E-wallets (GoPay, OVO, DANA)</div>
                                    <div>• Convenience Stores</div>
                                </div>
                            </div>

                            <!-- Delivery Date -->
                            <div>
                                <label
                                    for="requested_delivery_date"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Delivery Date
                                </label>
                                <input
                                    v-model="requested_delivery_date"
                                    type="date"
                                    id="requested_delivery_date"
                                    :min="minDate"
                                    required
                                    class="w-full px-4 py-2.5 rounded-xl border border-orange-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all duration-300 bg-white/50 backdrop-blur-sm"
                                />
                            </div>

                            <!-- Kustomisasi Pesanan -->
                            <div>
                                <label
                                    for="custom_order"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Custom Order
                                </label>
                                <textarea
                                    v-model="custom_order"
                                    id="custom_order"
                                    rows="3"
                                    placeholder="Masukkan kustomisasi pesanan yang Anda inginkan (Opsional)"
                                    class="w-full px-4 py-2.5 rounded-xl border border-orange-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all duration-300 bg-white/50 backdrop-blur-sm"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Total and Checkout -->
                    <div
                        class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-2xl shadow-xl p-6 text-white"
                    >
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-white/80">Total Amount</p>
                                <p class="text-3xl font-bold">
                                    {{ formatCurrency(totalPrice) }}
                                </p>
                            </div>
                            <button
                                @click="submitOrder"
                                class="bg-white text-orange-500 px-8 py-3 rounded-xl font-semibold hover:scale-105 hover:shadow-lg hover:shadow-white/20 transform transition-all duration-300"
                            >
                                Proceed to Payment
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <OrderHistory />
        </div>
    </GuestLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import axios from "axios";
import Swal from "sweetalert2";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import { Link } from "@inertiajs/vue3";
import OrderHistory from "@/frontend-components/OrderHistory.vue";

const cart = ref(null);
const errors = ref({});
const requested_delivery_date = ref(null);
const custom_order = ref("");

const minDate = computed(() => {
    const today = new Date();
    return today.toISOString().split("T")[0];
});

const submitOrder = async () => {
    try {
        const result = await Swal.fire({
            title: "Konfirmasi Pesanan",
            text: "Apakah Anda yakin ingin melanjutkan ke pembayaran?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Ya, Lanjutkan!",
        });

        if (result.isConfirmed) {
            // Create cart items array with product names
            const rawCartItems = Object.values(cart.value).map((item) => ({
                product_id: item.product_id,
                quantity: item.quantity,
                price: item.price,
                name: item.name || `Product ${item.product_id}`,
            }));

            // Prepare order data for Midtrans payment
            const orderData = {
                cart_items: rawCartItems,
                requested_delivery_date: requested_delivery_date.value,
                custom_order: custom_order.value || "",
            };

            // Show loading state
            Swal.fire({
                title: "Creating Payment...",
                text: "Please wait while we prepare your payment",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                },
            });

            // Create payment with Midtrans
            const response = await axios.post("/api/payments", orderData, {
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
            });

            if (response.data.success) {
                // Close loading dialog
                Swal.close();

                // Load Snap script and open payment
                const script = document.createElement("script");
                script.src = response.data.data.snap_url;
                script.setAttribute(
                    "data-client-key",
                    response.data.data.client_key
                );

                script.onload = () => {
                    // Open Snap payment popup
                    window.snap.pay(response.data.data.snap_token, {
                        onSuccess: (result) => {
                            console.log("Payment success:", result);
                            Swal.fire({
                                title: "Payment Successful!",
                                text: "Your payment has been processed successfully.",
                                icon: "success",
                                confirmButtonText: "View Order Status",
                            }).then(() => {
                                // Redirect to order status page
                                window.location.href = `/payment-result?order_id=${response.data.data.order_id}&status=success`;
                            });
                        },
                        onPending: (result) => {
                            console.log("Payment pending:", result);
                            Swal.fire({
                                title: "Payment Pending",
                                text: "Your payment is being processed. Please wait for confirmation.",
                                icon: "info",
                                confirmButtonText: "Check Status",
                            }).then(() => {
                                // Redirect to order status page
                                window.location.href = `/payment-result?order_id=${response.data.data.order_id}&status=pending`;
                            });
                        },
                        onError: (result) => {
                            console.log("Payment error:", result);
                            Swal.fire({
                                title: "Payment Failed",
                                text: "Your payment could not be processed. Please try again.",
                                icon: "error",
                                confirmButtonText: "Try Again",
                            });
                        },
                        onClose: () => {
                            console.log("Payment popup closed");
                            // User closed the payment popup without completing
                        },
                    });
                };

                script.onerror = () => {
                    Swal.fire({
                        title: "Error",
                        text: "Failed to load payment system. Please try again.",
                        icon: "error",
                    });
                };

                document.head.appendChild(script);
            } else {
                throw new Error(
                    response.data.message || "Failed to create payment"
                );
            }
        }
    } catch (error) {
        console.error("Error submitting order:", error);
        Swal.close(); // Close any loading dialog

        let errorMessage = "Failed to submit order";

        if (error.response && error.response.data) {
            if (error.response.data.errors) {
                errorMessage = Object.values(error.response.data.errors)
                    .flat()
                    .join(", ");
            } else if (error.response.data.message) {
                errorMessage = error.response.data.message;
            }
        } else if (error.message) {
            errorMessage = error.message;
        }

        Swal.fire({
            title: "Error",
            text: errorMessage,
            icon: "error",
        });
    }
};
const fetchCart = async () => {
    try {
        const response = await axios.get("/api/cart");
        cart.value = response.data.data;
    } catch (error) {
        console.error("Error fetching cart:", error);
        Swal.fire("Error", "Failed to fetch cart data", "error");
    }
};

const confirmUpdateCart = async (id, quantity) => {
    if (quantity < 1) return;

    try {
        const result = await Swal.fire({
            title: "Update Quantity",
            text: "Are you sure you want to update the quantity?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, update it!",
        });

        if (result.isConfirmed) {
            await updateCart(id, quantity);
        }
    } catch (error) {
        console.error("Error in confirmUpdateCart:", error);
        Swal.fire("Error", "Failed to update cart", "error");
    }
};

const updateCart = async (id, quantity) => {
    try {
        const response = await axios.post(`/api/cart/update/${id}`, {
            quantity,
        });
        cart.value = response.data.data;
        Swal.fire("Success", "Cart updated successfully", "success");
        fetchCart();
    } catch (error) {
        console.error("Failed to update cart", error);
        Swal.fire("Error", "Failed to update cart", "error");
    }
};

const confirmRemoveFromCart = async (id) => {
    try {
        const result = await Swal.fire({
            title: "Remove Item",
            text: "Are you sure you want to remove this item from the cart?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, remove it!",
        });

        if (result.isConfirmed) {
            await removeFromCart(id);
        }
    } catch (error) {
        console.error("Error in confirmRemoveFromCart:", error);
        Swal.fire("Error", "Failed to remove item from cart", "error");
    }
};

const removeFromCart = async (id) => {
    try {
        const response = await axios.post(`/api/cart/remove/${id}`);
        cart.value = response.data.data;
        Swal.fire(
            "Removed!",
            "The item has been removed from your cart.",
            "success"
        );
        fetchCart();
    } catch (error) {
        console.error("Failed to remove item from cart", error);
        Swal.fire("Error", "Failed to remove item from cart", "error");
    }
};
const totalPrice = computed(() => {
    if (!cart.value) return 0;
    return Object.values(cart.value).reduce(
        (acc, item) => acc + item.price * item.quantity,
        0
    );
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
    }).format(value);
};

onMounted(() => {
    fetchCart();
});
</script>
<style scoped>
/* Modal Transition Styles */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}
</style>
