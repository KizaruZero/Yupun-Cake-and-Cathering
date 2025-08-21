<template>
    <div>
        <!-- Payment Button -->
        <button
            @click="initiatePayment"
            :disabled="isLoading || !isFormValid"
            :class="buttonClasses"
            class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all duration-200"
        >
            <svg
                v-if="isLoading"
                class="animate-spin -ml-1 mr-3 h-5 w-5 text-white"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                ></circle>
                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                ></path>
            </svg>

            <span v-if="!isLoading">{{ buttonText }}</span>
            <span v-else>Processing Payment...</span>
        </button>

        <!-- Error Message -->
        <div v-if="error" class="mt-3 text-red-600 text-sm">
            {{ error }}
        </div>

        <!-- Success Message -->
        <div v-if="success" class="mt-3 text-green-600 text-sm">
            {{ success }}
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted, watch } from "vue";

export default {
    name: "MidtransSnapButton",
    props: {
        cartItems: {
            type: Array,
            required: true,
        },
        requestedDeliveryDate: {
            type: String,
            required: true,
        },
        customOrder: {
            type: String,
            default: "",
        },
        buttonText: {
            type: String,
            default: "Pay Now",
        },
        disabled: {
            type: Boolean,
            default: false,
        },
    },
    emits: [
        "payment-success",
        "payment-pending",
        "payment-error",
        "payment-close",
    ],
    setup(props, { emit }) {
        const isLoading = ref(false);
        const error = ref("");
        const success = ref("");
        const midtransConfig = ref(null);
        const snapLoaded = ref(false);

        const isFormValid = computed(() => {
            return (
                props.cartItems.length > 0 &&
                props.requestedDeliveryDate &&
                !props.disabled
            );
        });

        const buttonClasses = computed(() => {
            if (isLoading.value || !isFormValid.value) {
                return "bg-gray-400 cursor-not-allowed text-white";
            }
            return "bg-indigo-600 hover:bg-indigo-700 text-white";
        });

        const loadMidtransConfig = async () => {
            try {
                const response = await fetch("/api/payments/config");
                const data = await response.json();

                if (data.success) {
                    midtransConfig.value = data.data;
                    await loadSnapScript();
                } else {
                    throw new Error("Failed to load payment configuration");
                }
            } catch (err) {
                console.error("Error loading Midtrans config:", err);
                error.value = "Failed to initialize payment system";
            }
        };

        const loadSnapScript = () => {
            return new Promise((resolve, reject) => {
                if (window.snap) {
                    snapLoaded.value = true;
                    resolve();
                    return;
                }

                const script = document.createElement("script");
                script.src = midtransConfig.value.snap_url;
                script.setAttribute(
                    "data-client-key",
                    midtransConfig.value.client_key
                );

                script.onload = () => {
                    snapLoaded.value = true;
                    resolve();
                };

                script.onerror = () => {
                    reject(new Error("Failed to load Snap script"));
                };

                document.head.appendChild(script);
            });
        };

        const initiatePayment = async () => {
            if (!isFormValid.value || isLoading.value) {
                return;
            }

            isLoading.value = true;
            error.value = "";
            success.value = "";

            try {
                // Create payment token
                const response = await fetch("/api/payments", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document
                            .querySelector('meta[name="csrf-token"]')
                            ?.getAttribute("content"),
                        Authorization: `Bearer ${localStorage.getItem(
                            "auth_token"
                        )}`, // Adjust based on your auth implementation
                    },
                    body: JSON.stringify({
                        cart_items: props.cartItems,
                        requested_delivery_date: props.requestedDeliveryDate,
                        custom_order: props.customOrder,
                    }),
                });

                const data = await response.json();

                if (!data.success) {
                    throw new Error(data.message || "Failed to create payment");
                }

                // Open Snap payment popup
                if (window.snap && snapLoaded.value) {
                    window.snap.pay(data.data.snap_token, {
                        onSuccess: (result) => {
                            success.value = "Payment successful!";
                            emit("payment-success", {
                                order_id: data.data.order_id,
                                result: result,
                            });
                        },
                        onPending: (result) => {
                            success.value = "Payment is being processed";
                            emit("payment-pending", {
                                order_id: data.data.order_id,
                                result: result,
                            });
                        },
                        onError: (result) => {
                            error.value = "Payment failed";
                            emit("payment-error", {
                                order_id: data.data.order_id,
                                result: result,
                            });
                        },
                        onClose: () => {
                            emit("payment-close", {
                                order_id: data.data.order_id,
                            });
                        },
                    });
                } else {
                    throw new Error("Payment system not ready");
                }
            } catch (err) {
                console.error("Payment initiation error:", err);
                error.value = err.message || "Failed to initiate payment";
            } finally {
                isLoading.value = false;
            }
        };

        // Watch for changes in cart items to clear messages
        watch(
            () => props.cartItems,
            () => {
                error.value = "";
                success.value = "";
            }
        );

        onMounted(() => {
            loadMidtransConfig();
        });

        return {
            isLoading,
            error,
            success,
            isFormValid,
            buttonClasses,
            initiatePayment,
        };
    },
};
</script>

<style scoped>
/* Additional custom styles if needed */
</style>
