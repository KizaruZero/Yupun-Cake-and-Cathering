<template>
    <GuestLayout>
        <div
            class="min-h-screen bg-gradient-to-br from-orange-50 to-orange-100 py-8"
        >
            <div class="max-w-2xl mx-auto px-4">
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <!-- Loading State -->
                    <div v-if="isLoading" class="text-center py-8">
                        <div class="inline-flex items-center">
                            <svg
                                class="animate-spin h-8 w-8 text-orange-500"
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

                    <!-- Payment Status -->
                    <div v-else class="text-center">
                        <!-- Status Icon -->
                        <div class="mb-6">
                            <div
                                v-if="
                                    paymentStatus === 'success' ||
                                    paymentStatus === 'paid'
                                "
                                class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-green-100"
                            >
                                <svg
                                    class="h-10 w-10 text-green-600"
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
                                v-else-if="paymentStatus === 'pending'"
                                class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-yellow-100"
                            >
                                <svg
                                    class="h-10 w-10 text-yellow-600"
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
                                v-else
                                class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-red-100"
                            >
                                <svg
                                    class="h-10 w-10 text-red-600"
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
                        </div>

                        <!-- Status Title -->
                        <h1 class="text-3xl font-bold text-gray-900 mb-4">
                            {{ statusTitle }}
                        </h1>

                        <!-- Status Message -->
                        <p class="text-lg text-gray-600 mb-8">
                            {{ statusMessage }}
                        </p>

                        <!-- Order Details -->
                        <div
                            v-if="orderId"
                            class="bg-gray-50 rounded-xl p-6 mb-8"
                        >
                            <h3
                                class="text-lg font-semibold text-gray-900 mb-4"
                            >
                                Order Details
                            </h3>
                            <div class="space-y-3 text-left">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order ID:</span>
                                    <span class="font-mono text-gray-900">{{
                                        orderId
                                    }}</span>
                                </div>
                                <div
                                    v-if="paymentData"
                                    class="flex justify-between"
                                >
                                    <span class="text-gray-600">Status:</span>
                                    <span :class="statusBadgeClass">{{
                                        paymentData.status
                                    }}</span>
                                </div>
                                <div
                                    v-if="paymentData?.gross_amount"
                                    class="flex justify-between"
                                >
                                    <span class="text-gray-600">Amount:</span>
                                    <span class="font-semibold text-gray-900">{{
                                        formatCurrency(paymentData.gross_amount)
                                    }}</span>
                                </div>
                                <div
                                    v-if="paymentData?.payment_type"
                                    class="flex justify-between"
                                >
                                    <span class="text-gray-600"
                                        >Payment Method:</span
                                    >
                                    <span class="text-gray-900">{{
                                        formatPaymentType(
                                            paymentData.payment_type
                                        )
                                    }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div
                            class="flex flex-col sm:flex-row gap-4 justify-center"
                        >
                            <Link
                                href="/"
                                class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-xl text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-all duration-200"
                            >
                                Continue Shopping
                            </Link>

                            <Link
                                href="/order-history"
                                class="inline-flex items-center justify-center px-6 py-3 border border-gray-300 text-base font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-all duration-200"
                            >
                                View Orders
                            </Link>

                            <button
                                v-if="
                                    orderId &&
                                    (paymentStatus === 'pending' ||
                                        paymentStatus === 'unfinish')
                                "
                                @click="checkPaymentStatus"
                                :disabled="isRefreshing"
                                class="inline-flex items-center justify-center px-6 py-3 border border-blue-300 text-base font-medium rounded-xl text-blue-700 bg-blue-50 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-200 disabled:opacity-50"
                            >
                                <svg
                                    v-if="isRefreshing"
                                    class="animate-spin -ml-1 mr-2 h-4 w-4"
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
                                {{
                                    isRefreshing
                                        ? "Checking..."
                                        : "Check Status"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { Link } from "@inertiajs/vue3";
import GuestLayout from "@/Layouts/GuestLayout.vue";

// Get URL parameters
const urlParams = new URLSearchParams(window.location.search);
const orderId = ref(urlParams.get("order_id"));
const paymentStatus = ref(urlParams.get("status"));

const isLoading = ref(true);
const isRefreshing = ref(false);
const paymentData = ref(null);

const statusTitle = computed(() => {
    switch (paymentStatus.value) {
        case "success":
        case "paid":
            return "Payment Successful!";
        case "pending":
            return "Payment Pending";
        case "unfinish":
            return "Payment Incomplete";
        case "error":
        case "failed":
            return "Payment Failed";
        default:
            return "Payment Status";
    }
});

const statusMessage = computed(() => {
    switch (paymentStatus.value) {
        case "success":
        case "paid":
            return "Your payment has been processed successfully. Your order is confirmed and will be processed soon.";
        case "pending":
            return "Your payment is being processed. Please wait for confirmation. You will receive an update shortly.";
        case "unfinish":
            return "Your payment was not completed. You can retry the payment or contact support if you need assistance.";
        case "error":
        case "failed":
            return "Your payment could not be processed. Please try again or use a different payment method.";
        default:
            return "Checking your payment status...";
    }
});

const statusBadgeClass = computed(() => {
    if (!paymentData.value)
        return "px-3 py-1 text-sm font-semibold rounded-full bg-gray-100 text-gray-800";

    switch (paymentData.value.status) {
        case "paid":
            return "px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800";
        case "pending":
            return "px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800";
        case "failed":
        case "cancelled":
        case "expired":
            return "px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800";
        default:
            return "px-3 py-1 text-sm font-semibold rounded-full bg-gray-100 text-gray-800";
    }
});

const checkPaymentStatus = async () => {
    if (!orderId.value) return;

    isRefreshing.value = true;

    try {
        const response = await fetch(`/api/payments/${orderId.value}/status`, {
            headers: {
                Authorization: `Bearer ${localStorage.getItem("auth_token")}`,
                Accept: "application/json",
            },
        });

        const data = await response.json();

        if (data.success) {
            paymentData.value = data.data;
            paymentStatus.value = data.data.status;

            // Update URL without reload
            const newUrl = new URL(window.location);
            newUrl.searchParams.set("status", data.data.status);
            window.history.replaceState({}, "", newUrl);
        }
    } catch (error) {
        console.error("Error checking payment status:", error);
    } finally {
        isRefreshing.value = false;
    }
};

const formatCurrency = (amount) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
};

const formatPaymentType = (paymentType) => {
    if (!paymentType) return "Unknown";
    return paymentType
        .replace(/_/g, " ")
        .replace(/\b\w/g, (l) => l.toUpperCase());
};

onMounted(async () => {
    // If we have an order ID, try to get the latest status
    if (orderId.value) {
        await checkPaymentStatus();
    }
    isLoading.value = false;
});
</script>

<style scoped>
/* Additional styles if needed */
</style>
