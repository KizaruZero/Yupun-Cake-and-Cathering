<template>
    <div class="bg-white shadow-lg rounded-lg p-6 max-w-md mx-auto">
        <!-- Loading State -->
        <div v-if="isLoading" class="text-center">
            <div class="inline-flex items-center">
                <svg
                    class="animate-spin h-8 w-8 text-indigo-600"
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
                <span class="ml-3 text-lg font-medium text-gray-900"
                    >Checking payment status...</span
                >
            </div>
        </div>

        <!-- Payment Status Display -->
        <div v-else-if="paymentData" class="text-center">
            <!-- Status Icon -->
            <div class="mb-4">
                <div
                    v-if="paymentData.status === 'paid'"
                    class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100"
                >
                    <svg
                        class="h-8 w-8 text-green-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M5 13l4 4L19 7"
                        ></path>
                    </svg>
                </div>
                <div
                    v-else-if="paymentData.status === 'pending'"
                    class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-yellow-100"
                >
                    <svg
                        class="h-8 w-8 text-yellow-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                </div>
                <div
                    v-else-if="
                        paymentData.status === 'failed' ||
                        paymentData.status === 'cancelled' ||
                        paymentData.status === 'expired'
                    "
                    class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100"
                >
                    <svg
                        class="h-8 w-8 text-red-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        ></path>
                    </svg>
                </div>
                <div
                    v-else
                    class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-gray-100"
                >
                    <svg
                        class="h-8 w-8 text-gray-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                </div>
            </div>

            <!-- Status Title -->
            <h3 class="text-xl font-semibold text-gray-900 mb-2">
                {{ statusTitle }}
            </h3>

            <!-- Status Message -->
            <p class="text-gray-600 mb-6">
                {{ statusMessage }}
            </p>

            <!-- Order Details -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                <h4 class="font-medium text-gray-900 mb-3">Order Details</h4>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Order ID:</span>
                        <span class="font-mono text-gray-900">{{
                            paymentData.order_id
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Status:</span>
                        <span :class="statusBadgeClass">{{ statusText }}</span>
                    </div>
                    <div
                        v-if="paymentData.payment_type"
                        class="flex justify-between"
                    >
                        <span class="text-gray-600">Payment Method:</span>
                        <span class="text-gray-900">{{
                            formatPaymentType(paymentData.payment_type)
                        }}</span>
                    </div>
                    <div
                        v-if="paymentData.gross_amount"
                        class="flex justify-between"
                    >
                        <span class="text-gray-600">Amount:</span>
                        <span class="font-semibold text-gray-900">{{
                            formatCurrency(paymentData.gross_amount)
                        }}</span>
                    </div>
                    <div
                        v-if="paymentData.payment_completed_at"
                        class="flex justify-between"
                    >
                        <span class="text-gray-600">Completed At:</span>
                        <span class="text-gray-900">{{
                            formatDate(paymentData.payment_completed_at)
                        }}</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex space-x-3">
                <button
                    v-if="canRetry"
                    @click="$emit('retry-payment')"
                    class="flex-1 bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    Retry Payment
                </button>

                <button
                    v-if="canCancel"
                    @click="cancelPayment"
                    :disabled="isCancelling"
                    class="flex-1 bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span v-if="!isCancelling">Cancel Payment</span>
                    <span v-else>Cancelling...</span>
                </button>

                <button
                    @click="refreshStatus"
                    :disabled="isRefreshing"
                    class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors disabled:opacity-50"
                >
                    <svg
                        v-if="isRefreshing"
                        class="animate-spin h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                        ></path>
                    </svg>
                    <span v-else>Refresh</span>
                </button>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="text-center">
            <div
                class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4"
            >
                <svg
                    class="h-8 w-8 text-red-600"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                    ></path>
                </svg>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Error</h3>
            <p class="text-gray-600 mb-6">{{ error }}</p>
            <button
                @click="refreshStatus"
                class="bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
            >
                Try Again
            </button>
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted, watch } from "vue";

export default {
    name: "PaymentStatus",
    props: {
        orderId: {
            type: String,
            required: true,
        },
        autoRefresh: {
            type: Boolean,
            default: false,
        },
        refreshInterval: {
            type: Number,
            default: 30000, // 30 seconds
        },
    },
    emits: ["status-updated", "retry-payment", "payment-cancelled"],
    setup(props, { emit }) {
        const isLoading = ref(true);
        const isRefreshing = ref(false);
        const isCancelling = ref(false);
        const error = ref("");
        const paymentData = ref(null);
        const refreshTimer = ref(null);

        const statusTitle = computed(() => {
            if (!paymentData.value) return "";

            switch (paymentData.value.status) {
                case "paid":
                    return "Payment Successful!";
                case "pending":
                    return "Payment Pending";
                case "failed":
                    return "Payment Failed";
                case "cancelled":
                    return "Payment Cancelled";
                case "expired":
                    return "Payment Expired";
                case "refunded":
                    return "Payment Refunded";
                default:
                    return "Payment Status";
            }
        });

        const statusMessage = computed(() => {
            if (!paymentData.value) return "";

            switch (paymentData.value.status) {
                case "paid":
                    return "Your payment has been processed successfully. Your order is confirmed.";
                case "pending":
                    return "Your payment is being processed. Please wait for confirmation.";
                case "failed":
                    return "Your payment could not be processed. Please try again.";
                case "cancelled":
                    return "This payment has been cancelled.";
                case "expired":
                    return "This payment has expired. Please create a new order.";
                case "refunded":
                    return "This payment has been refunded.";
                default:
                    return "Checking payment status...";
            }
        });

        const statusText = computed(() => {
            if (!paymentData.value) return "";
            return (
                paymentData.value.status.charAt(0).toUpperCase() +
                paymentData.value.status.slice(1)
            );
        });

        const statusBadgeClass = computed(() => {
            if (!paymentData.value) return "";

            switch (paymentData.value.status) {
                case "paid":
                    return "px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800";
                case "pending":
                    return "px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800";
                case "failed":
                case "cancelled":
                case "expired":
                    return "px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800";
                case "refunded":
                    return "px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800";
                default:
                    return "px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800";
            }
        });

        const canRetry = computed(() => {
            return (
                paymentData.value &&
                ["failed", "expired"].includes(paymentData.value.status)
            );
        });

        const canCancel = computed(() => {
            return (
                paymentData.value &&
                ["pending"].includes(paymentData.value.status)
            );
        });

        const fetchPaymentStatus = async () => {
            try {
                const response = await fetch(
                    `/api/payments/${props.orderId}/status`,
                    {
                        headers: {
                            Authorization: `Bearer ${localStorage.getItem(
                                "auth_token"
                            )}`, // Adjust based on your auth implementation
                        },
                    }
                );

                const data = await response.json();

                if (data.success) {
                    paymentData.value = data.data;
                    emit("status-updated", data.data);
                } else {
                    throw new Error(
                        data.message || "Failed to fetch payment status"
                    );
                }
            } catch (err) {
                console.error("Error fetching payment status:", err);
                error.value = err.message || "Failed to load payment status";
            }
        };

        const refreshStatus = async () => {
            isRefreshing.value = true;
            error.value = "";

            await fetchPaymentStatus();

            isRefreshing.value = false;
        };

        const cancelPayment = async () => {
            if (!confirm("Are you sure you want to cancel this payment?")) {
                return;
            }

            isCancelling.value = true;

            try {
                const response = await fetch(
                    `/api/payments/${props.orderId}/cancel`,
                    {
                        method: "POST",
                        headers: {
                            Authorization: `Bearer ${localStorage.getItem(
                                "auth_token"
                            )}`,
                            "Content-Type": "application/json",
                        },
                    }
                );

                const data = await response.json();

                if (data.success) {
                    await fetchPaymentStatus(); // Refresh status
                    emit("payment-cancelled", props.orderId);
                } else {
                    throw new Error(data.message || "Failed to cancel payment");
                }
            } catch (err) {
                console.error("Error cancelling payment:", err);
                error.value = err.message || "Failed to cancel payment";
            } finally {
                isCancelling.value = false;
            }
        };

        const formatPaymentType = (paymentType) => {
            return paymentType
                .replace(/_/g, " ")
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        const formatCurrency = (amount) => {
            return new Intl.NumberFormat("id-ID", {
                style: "currency",
                currency: "IDR",
            }).format(amount);
        };

        const formatDate = (dateString) => {
            return new Date(dateString).toLocaleString("id-ID", {
                year: "numeric",
                month: "long",
                day: "numeric",
                hour: "2-digit",
                minute: "2-digit",
            });
        };

        const startAutoRefresh = () => {
            if (props.autoRefresh && paymentData.value?.status === "pending") {
                refreshTimer.value = setInterval(() => {
                    fetchPaymentStatus();
                }, props.refreshInterval);
            }
        };

        const stopAutoRefresh = () => {
            if (refreshTimer.value) {
                clearInterval(refreshTimer.value);
                refreshTimer.value = null;
            }
        };

        // Watch for status changes to manage auto-refresh
        watch(
            () => paymentData.value?.status,
            (newStatus, oldStatus) => {
                if (newStatus !== "pending") {
                    stopAutoRefresh();
                } else if (props.autoRefresh) {
                    startAutoRefresh();
                }
            }
        );

        onMounted(async () => {
            await fetchPaymentStatus();
            isLoading.value = false;

            if (props.autoRefresh) {
                startAutoRefresh();
            }
        });

        // Cleanup on unmount
        const cleanup = () => {
            stopAutoRefresh();
        };

        return {
            isLoading,
            isRefreshing,
            isCancelling,
            error,
            paymentData,
            statusTitle,
            statusMessage,
            statusText,
            statusBadgeClass,
            canRetry,
            canCancel,
            refreshStatus,
            cancelPayment,
            formatPaymentType,
            formatCurrency,
            formatDate,
            cleanup,
        };
    },
    beforeUnmount() {
        this.cleanup();
    },
};
</script>

<style scoped>
/* Additional custom styles if needed */
</style>
