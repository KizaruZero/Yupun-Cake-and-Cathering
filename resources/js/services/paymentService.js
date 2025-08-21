/**
 * Payment Service for Midtrans integration
 */

class PaymentService {
    constructor() {
        this.baseUrl = "/api/payments";
        this.defaultHeaders = {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
        };
    }

    /**
     * Get CSRF token from meta tag
     */
    getCsrfToken() {
        const token = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content");
        return token;
    }

    /**
     * Get auth token (adjust based on your auth implementation)
     */
    getAuthToken() {
        // For Sanctum/API tokens
        return (
            localStorage.getItem("auth_token") ||
            sessionStorage.getItem("auth_token")
        );
    }

    /**
     * Build headers with authentication
     */
    getHeaders(includeAuth = true) {
        const headers = { ...this.defaultHeaders };

        const csrfToken = this.getCsrfToken();
        if (csrfToken) {
            headers["X-CSRF-TOKEN"] = csrfToken;
        }

        if (includeAuth) {
            const authToken = this.getAuthToken();
            if (authToken) {
                headers["Authorization"] = `Bearer ${authToken}`;
            }
        }

        return headers;
    }

    /**
     * Handle API response
     */
    async handleResponse(response) {
        const data = await response.json();

        if (!response.ok) {
            throw new Error(
                data.message || `HTTP error! status: ${response.status}`
            );
        }

        return data;
    }

    /**
     * Get Midtrans configuration
     */
    async getConfig() {
        try {
            const response = await fetch(`${this.baseUrl}/config`, {
                method: "GET",
                headers: this.getHeaders(false),
            });

            return await this.handleResponse(response);
        } catch (error) {
            console.error("Error fetching payment config:", error);
            throw error;
        }
    }

    /**
     * Create payment token
     */
    async createPayment(orderData) {
        try {
            const response = await fetch(this.baseUrl, {
                method: "POST",
                headers: this.getHeaders(),
                body: JSON.stringify(orderData),
            });

            return await this.handleResponse(response);
        } catch (error) {
            console.error("Error creating payment:", error);
            throw error;
        }
    }

    /**
     * Get payment status
     */
    async getPaymentStatus(orderId) {
        try {
            const response = await fetch(`${this.baseUrl}/${orderId}/status`, {
                method: "GET",
                headers: this.getHeaders(),
            });

            return await this.handleResponse(response);
        } catch (error) {
            console.error("Error fetching payment status:", error);
            throw error;
        }
    }

    /**
     * Cancel payment
     */
    async cancelPayment(orderId) {
        try {
            const response = await fetch(`${this.baseUrl}/${orderId}/cancel`, {
                method: "POST",
                headers: this.getHeaders(),
            });

            return await this.handleResponse(response);
        } catch (error) {
            console.error("Error cancelling payment:", error);
            throw error;
        }
    }

    /**
     * Load Snap script dynamically
     */
    async loadSnapScript(clientKey, snapUrl) {
        return new Promise((resolve, reject) => {
            // Check if already loaded
            if (window.snap) {
                resolve(window.snap);
                return;
            }

            // Create script element
            const script = document.createElement("script");
            script.src = snapUrl;
            script.setAttribute("data-client-key", clientKey);

            script.onload = () => {
                if (window.snap) {
                    resolve(window.snap);
                } else {
                    reject(new Error("Snap not available after script load"));
                }
            };

            script.onerror = () => {
                reject(new Error("Failed to load Snap script"));
            };

            document.head.appendChild(script);
        });
    }

    /**
     * Initialize payment with Snap
     */
    async initializePayment(orderData, callbacks = {}) {
        try {
            // Get config first
            const configResponse = await this.getConfig();
            const config = configResponse.data;

            // Load Snap script
            await this.loadSnapScript(config.client_key, config.snap_url);

            // Create payment
            const paymentResponse = await this.createPayment(orderData);
            const paymentData = paymentResponse.data;

            // Open Snap payment
            window.snap.pay(paymentData.snap_token, {
                onSuccess: (result) => {
                    console.log("Payment success:", result);
                    if (callbacks.onSuccess) {
                        callbacks.onSuccess(result, paymentData.order_id);
                    }
                },
                onPending: (result) => {
                    console.log("Payment pending:", result);
                    if (callbacks.onPending) {
                        callbacks.onPending(result, paymentData.order_id);
                    }
                },
                onError: (result) => {
                    console.log("Payment error:", result);
                    if (callbacks.onError) {
                        callbacks.onError(result, paymentData.order_id);
                    }
                },
                onClose: () => {
                    console.log("Payment popup closed");
                    if (callbacks.onClose) {
                        callbacks.onClose(paymentData.order_id);
                    }
                },
            });

            return {
                success: true,
                order_id: paymentData.order_id,
                snap_token: paymentData.snap_token,
            };
        } catch (error) {
            console.error("Payment initialization error:", error);
            throw error;
        }
    }

    /**
     * Format currency for display
     */
    formatCurrency(amount, currency = "IDR") {
        return new Intl.NumberFormat("id-ID", {
            style: "currency",
            currency: currency,
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(amount);
    }

    /**
     * Format payment type for display
     */
    formatPaymentType(paymentType) {
        if (!paymentType) return "Unknown";

        const formatted = paymentType
            .replace(/_/g, " ")
            .replace(/\b\w/g, (l) => l.toUpperCase());

        // Handle specific cases
        const typeMap = {
            "Credit Card": "Credit Card",
            "Bank Transfer": "Bank Transfer",
            "E Wallet": "E-Wallet",
            "Over The Counter": "Over The Counter",
            "Cardless Credit": "Cardless Credit",
        };

        return typeMap[formatted] || formatted;
    }

    /**
     * Get status color class for UI
     */
    getStatusColorClass(status) {
        const colorMap = {
            paid: "text-green-600 bg-green-100",
            pending: "text-yellow-600 bg-yellow-100",
            failed: "text-red-600 bg-red-100",
            cancelled: "text-red-600 bg-red-100",
            expired: "text-red-600 bg-red-100",
            refunded: "text-gray-600 bg-gray-100",
            created: "text-blue-600 bg-blue-100",
        };

        return colorMap[status] || "text-gray-600 bg-gray-100";
    }

    /**
     * Check if status allows retry
     */
    canRetryPayment(status) {
        return ["failed", "expired", "cancelled"].includes(status);
    }

    /**
     * Check if status allows cancellation
     */
    canCancelPayment(status) {
        return ["pending", "created"].includes(status);
    }
}

// Export singleton instance
const paymentService = new PaymentService();
export default paymentService;

// Also export class for custom instances
export { PaymentService };
