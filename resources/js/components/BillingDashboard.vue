<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 text-center">
                <h1 class="text-3xl font-bold text-gray-900">Billing Dashboard</h1>
                <p class="mt-2 text-gray-600">
                    {{ isAdmin ? 'Admin Panel - Manage all users and payments' : 'View your balance and latest transactions' }}
                </p>
            </div>

            <!-- WebSocket Status -->
            <div class="mb-6 rounded-lg bg-white p-4 shadow">
                <h2 class="mb-2 text-lg font-semibold">Real-time Status</h2>
                <div class="flex items-center space-x-2">
                    <div class="h-3 w-3 rounded-full" :class="isWebSocketConnected ? 'bg-green-400' : 'bg-red-400'"></div>
                    <span class="text-sm text-gray-600">
                        {{ isWebSocketConnected ? 'WebSocket Connected' : 'WebSocket Disconnected' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-gray-500">{{ echoStatus }}</p>
                <p v-if="!isWebSocketConnected" class="mt-1 text-xs text-red-600">⚠️ Real-time updates disabled - please refresh the page</p>
                <p v-else class="mt-1 text-xs text-green-600">🚀 Real-time WebSocket updates active via Laravel Reverb</p>
            </div>

            <!-- User Info Section -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900">
                            {{ isAdmin ? 'Admin Dashboard' : 'Your Account' }}
                        </h2>
                        <p class="mt-2 text-3xl font-bold text-green-600">${{ formatCurrency(currentBalance) }}</p>
                        <p class="mt-1 text-sm text-gray-600">{{ customerInfo?.user?.name }} ({{ customerInfo?.user?.email }})</p>
                        <p v-if="isAdmin" class="mt-1 text-sm font-medium text-blue-600">⭐ Administrator</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Last Updated</p>
                        <p class="text-sm font-medium text-gray-900">{{ lastUpdated }}</p>
                    </div>
                </div>
            </div>

            <!-- Admin Payment Flow Card -->
            <div v-if="isAdmin" class="mb-6 rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold text-gray-900">💳 Admin Payment Control</h2>

                <form @submit.prevent="initiatePayment" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="customer" class="mb-2 block text-sm font-medium text-gray-700"> Select Recipient </label>
                            <select
                                id="customer"
                                v-model="selectedCustomerId"
                                class="w-full rounded-md border border-gray-300 p-2 text-gray-900"
                                required
                            >
                                <option value="">Choose a recipient...</option>
                                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                    {{ customer.name }} ({{ customer.email }}) - ${{ formatCurrency(customer.balance || 0) }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="amount" class="mb-2 block text-sm font-medium text-gray-700"> Amount ($) </label>
                            <input
                                id="amount"
                                v-model="paymentAmount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                class="w-full rounded-md border border-gray-300 p-2 text-gray-900"
                                placeholder="0.00"
                                required
                            />
                        </div>
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-medium text-gray-700"> Payment Description </label>
                        <input
                            id="description"
                            v-model="paymentDescription"
                            type="text"
                            class="w-full rounded-md border border-gray-300 p-2 text-gray-900"
                            placeholder="e.g., Bonus payment, Refund, etc."
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="isProcessing"
                        class="w-full rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span v-if="isProcessing">Processing Payment...</span>
                        <span v-else>💸 Send Payment</span>
                    </button>
                </form>
            </div>

            <!-- User Latest Transaction Card -->
            <div v-if="!isAdmin && customerInfo?.latest_transaction" class="mb-6 rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold text-gray-900">📋 Latest Transaction</h2>

                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-3">
                                <span class="text-sm font-medium text-gray-900">
                                    {{ customerInfo.latest_transaction.transaction_id }}
                                </span>
                                <span
                                    :class="{
                                        'bg-green-100 text-green-800': customerInfo.latest_transaction.status === 'successful',
                                        'bg-red-100 text-red-800': customerInfo.latest_transaction.status === 'failed',
                                        'bg-yellow-100 text-yellow-800': customerInfo.latest_transaction.status === 'pending',
                                    }"
                                    class="inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                >
                                    {{ customerInfo.latest_transaction.status }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ customerInfo.latest_transaction.description || 'No description' }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ formatDate(customerInfo.latest_transaction.created_at) }}
                            </p>
                            <p class="mt-1 text-sm text-gray-700">
                                <span v-if="customerInfo.latest_transaction.is_received">
                                    📥 Received from {{ customerInfo.latest_transaction.other_party }}
                                </span>
                                <span v-else> 📤 Sent to {{ customerInfo.latest_transaction.other_party }} </span>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-semibold text-gray-900">${{ formatCurrency(customerInfo.latest_transaction.amount) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Users Overview -->
            <div v-if="isAdmin" class="mb-6 rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold text-gray-900">👥 Users Overview</h2>

                <div v-if="customers.length === 0" class="py-8 text-center">
                    <p class="text-gray-500">No users found</p>
                </div>

                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="customer in customers"
                        :key="customer.id"
                        class="rounded-lg border border-gray-200 p-4 transition-shadow hover:shadow-md"
                    >
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="font-medium text-gray-900">{{ customer.name }}</h3>
                            <span v-if="customer.is_admin" class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-800"> Admin </span>
                        </div>
                        <p class="mb-2 text-sm text-gray-600">{{ customer.email }}</p>
                        <p class="text-lg font-semibold text-green-600">${{ formatCurrency(customer.balance || 0) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Status: {{ customer.is_active ? 'Active' : 'Inactive' }}</p>
                    </div>
                </div>
            </div>

            <!-- Recent Payments (Admin Only) -->
            <div v-if="isAdmin && recentPayments.length > 0" class="rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold text-gray-900">📊 Recent Payments</h2>

                <div class="space-y-4">
                    <div v-for="payment in recentPayments" :key="payment.id" class="rounded-lg border border-gray-200 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3">
                                    <span class="text-sm font-medium text-gray-900">
                                        {{ payment.transaction_id }}
                                    </span>
                                    <span :class="getStatusClass(payment.status)" class="inline-flex rounded-full px-2 py-1 text-xs font-medium">
                                        {{ payment.status }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ payment.description || 'No description' }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ formatDate(payment.created_at) }}
                                </p>
                                <p class="mt-1 text-sm text-gray-700">💸 {{ payment.sender_name }} → {{ payment.recipient_name }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-semibold text-gray-900">${{ formatCurrency(payment.amount) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- No Recent Payments Message -->
            <div v-if="!isAdmin && !customerInfo?.latest_transaction" class="rounded-lg bg-white p-6 shadow">
                <div class="py-8 text-center">
                    <p class="text-gray-500">No transactions found</p>
                    <p class="mt-1 text-sm text-gray-400">Your transaction history will appear here</p>
                </div>
            </div>

            <!-- Notifications -->
            <div class="fixed top-4 right-4 z-50 space-y-2">
                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    :class="getNotificationClass(notification.type)"
                    class="max-w-sm rounded-md p-4 shadow-lg"
                >
                    <p class="text-sm font-medium">{{ notification.message }}</p>
                    <button @click="removeNotification(notification.id)" class="ml-2 text-xs underline hover:no-underline">Dismiss</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

// Types
interface Customer {
    id: string;
    name: string;
    email: string;
    balance?: number;
    is_admin?: boolean;
    is_active?: boolean;
}

interface Payment {
    id: string;
    transaction_id: string;
    amount: number;
    status: string;
    description?: string;
    created_at: string;
    sender_name?: string;
    recipient_name?: string;
}

interface Notification {
    id: number;
    type: string;
    message: string;
}

interface PaymentStatusEvent {
    payment_id: string;
    sender_id: string;
    recipient_id: string;
    sender_name: string;
    recipient_name: string;
    amount: number;
    old_status: string;
    new_status: string;
    sender_balance: number;
    recipient_balance: number;
    timestamp: string;
}

interface CustomerInfo {
    user: {
        id: string;
        name: string;
        email: string;
        balance: number;
        balance_formatted: string;
        is_admin?: boolean;
    };
    latest_transaction?: {
        id: string;
        transaction_id: string;
        amount: number;
        status: string;
        description?: string;
        created_at: string;
        is_received: boolean;
        other_party: string;
    };
}

// Reactive state
const customers = ref<Customer[]>([]);
const selectedCustomerId = ref<string>('');
const currentBalance = ref<number>(0);
const recentPayments = ref<Payment[]>([]);
const paymentAmount = ref<string>('');
const paymentDescription = ref<string>('');
const isProcessing = ref<boolean>(false);
const currentPayment = ref<Payment | null>(null);
const notifications = ref<Notification[]>([]);
const echo = ref<any>(null);
const isWebSocketConnected = ref<boolean>(false);
const echoStatus = ref<string>('Checking...');
const customerInfo = ref<CustomerInfo | null>(null);
const lastUpdated = ref<string>('Never');

// Computed properties
const isAdmin = computed(() => {
    // Check if the current logged-in user has admin privileges
    return customerInfo.value?.user?.is_admin === true;
});

// Load customers
const loadCustomers = async (): Promise<void> => {
    try {
        const response = await fetch('/api/customers', {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        customers.value = ((await response.json()) as { users: Customer[] }).users;
    } catch (error) {
        console.error('Error loading customers:', error);
        addNotification('error', 'Failed to load customers');
    }
};

// Load customer info
const loadCustomerInfo = async (): Promise<void> => {
    try {
        const response = await fetch('/api/payments/user-info', {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();
        customerInfo.value = data;
        currentBalance.value = data.user.balance;
        lastUpdated.value = new Date().toLocaleTimeString();

        // Subscribe to user's private channel for real-time updates
        if (data.user.id) {
            subscribeToUserChannel();
        }

        console.log('User info loaded:', data);
    } catch (error) {
        console.error('Error loading user info:', error);
        addNotification('error', 'Failed to load user information');
    }
};

// Set up global event listener for payment events (called once)
const setupGlobalEventListeners = (): void => {
    console.log('Setting up global event listeners...');

    if (!(window as any).Echo) {
        console.error('Echo not available for global event listeners');
        return;
    }

    try {
        // Subscribe to a single "payments" channel that all users can access
        const paymentsChannel = (window as any).Echo.channel('payments');

        // Set up the event listener ONCE
        paymentsChannel.listen('payment.status.changed', (event: PaymentStatusEvent) => {
            console.log('🎉 Payment Status Event Received:', {
                payment_id: event.payment_id,
                amount: event.amount,
                status: event.new_status,
                sender: event.sender_name,
                recipient: event.recipient_name,
            });

            isWebSocketConnected.value = true;
            echoStatus.value = 'Connected and receiving events';

            // Check if this event is relevant to the current user
            if (customerInfo.value?.user?.id) {
                const currentUserId = customerInfo.value.user.id;

                if (event.sender_id == currentUserId || event.recipient_id == currentUserId) {
                    console.log('✅ Processing payment event for current user');
                    handlePaymentStatusUpdate(event);
                } else {
                    console.log('ℹ️ Payment event not relevant to current user');
                }
            } else {
                console.log('⚠️ No user info available, cannot process event');
            }
        });

        // Add test event listener
        paymentsChannel.listen('test.websocket.event', (event: any) => {
            console.log('🧪 Test WebSocket Event:', event.message);
            addNotification('success', `Test event received: ${event.message}`);
        });

        // Set up error handling for the channel
        if (typeof paymentsChannel.error === 'function') {
            paymentsChannel.error((error: any) => {
                console.error('❌ WebSocket Error:', error);
                isWebSocketConnected.value = false;
                echoStatus.value = 'Channel error';
                addNotification('error', 'Real-time connection error.');
            });
        }

        // Test if the channel is subscribed successfully
        if (typeof paymentsChannel.subscribed === 'function') {
            paymentsChannel.subscribed(() => {
                console.log('✅ WebSocket: Successfully subscribed to payments channel');
                addNotification('success', 'Successfully subscribed to real-time updates');
            });
        }

        // Store the channel reference
        echo.value = paymentsChannel;

        console.log('✅ WebSocket: Global event listeners configured');
        isWebSocketConnected.value = true;
        echoStatus.value = 'WebSocket Connected';
        addNotification('success', 'Connected to real-time payment updates');
    } catch (error) {
        console.error('Failed to set up global event listeners:', error);
        isWebSocketConnected.value = false;
        echoStatus.value = 'Event listener setup failed';
        addNotification('error', 'Failed to set up real-time updates.');
    }
};

// Subscribe to user's WebSocket channel for real-time updates
const subscribeToUserChannel = (): void => {
    // Check if Echo is available
    if (!(window as any).Echo) {
        console.error('❌ Echo is not available! Cannot subscribe to WebSocket channel.');
        echoStatus.value = 'Echo not available';
        addNotification('error', 'WebSocket connection not available.');
        return;
    }

    try {
        // Set up global event listeners (only once)
        setupGlobalEventListeners();
    } catch (error) {
        console.error('❌ WebSocket: Connection setup failed:', error instanceof Error ? error.message : String(error));
        isWebSocketConnected.value = false;
        echoStatus.value = 'WebSocket connection failed';
        addNotification('error', 'WebSocket connection failed. Real-time updates disabled.');
    }
};

// Handle payment status updates from WebSocket
const handlePaymentStatusUpdate = (data: PaymentStatusEvent): void => {
    console.log('Processing WebSocket payment update:', data);

    // Update balance if this user is the recipient
    if (customerInfo.value?.user?.id === data.recipient_id) {
        currentBalance.value = data.recipient_balance;
        customerInfo.value.user.balance = data.recipient_balance;
        lastUpdated.value = new Date().toLocaleTimeString();
        addNotification('success', `Balance updated: $${data.amount} received. New balance: $${data.recipient_balance}`);
    }

    // Update balance if this user is the sender
    if (customerInfo.value?.user?.id === data.sender_id) {
        currentBalance.value = data.sender_balance;
        customerInfo.value.user.balance = data.sender_balance;
        lastUpdated.value = new Date().toLocaleTimeString();
        addNotification('info', `Payment sent: $${data.amount} to recipient. New balance: $${data.sender_balance}`);
    }

    // Reload user info to get latest transaction
    loadCustomerInfo();
};

// Initiate payment (admin only)
const initiatePayment = async (): Promise<void> => {
    if (!selectedCustomerId.value || !paymentAmount.value || !isAdmin.value) {
        addNotification('error', 'Only administrators can initiate payments');
        return;
    }

    isProcessing.value = true;

    try {
        // Fetch fresh CSRF token
        const csrfResponse = await fetch('/csrf-token', {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!csrfResponse.ok) {
            throw new Error('Failed to fetch CSRF token');
        }

        const csrfData = await csrfResponse.json();
        const csrfToken = csrfData.token;

        const response = await fetch('/api/admin/payments/process', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                recipient_id: selectedCustomerId.value,
                amount: parseFloat(paymentAmount.value),
                description: paymentDescription.value,
            }),
        });

        const data = await response.json();

        if (response.ok) {
            currentPayment.value = data.payment;
            addNotification('success', 'Admin payment initiated successfully');

            // Clear form
            paymentAmount.value = '';
            paymentDescription.value = '';
            selectedCustomerId.value = '';

            // Reload customers to get updated balances
            loadCustomers();

            console.log('Admin payment initiated - WebSocket will provide real-time updates');
        } else {
            addNotification('error', data.message || 'Payment initiation failed');
        }
    } catch (error) {
        console.error('Error initiating payment:', error);
        addNotification('error', 'Failed to initiate payment');
    } finally {
        isProcessing.value = false;
    }
};

// Add notification
const addNotification = (type: string, message: string): void => {
    const id = Date.now();
    notifications.value.push({ id, type, message });

    // Remove notification after 5 seconds
    setTimeout(() => {
        removeNotification(id);
    }, 5000);
};

// Remove notification
const removeNotification = (id: number): void => {
    notifications.value = notifications.value.filter((n) => n.id !== id);
};

// Utility functions
const formatCurrency = (amount: number): string => {
    return parseFloat(amount.toString()).toFixed(2);
};

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleDateString();
};

const getStatusClass = (status: string): string => {
    const classes: { [key: string]: string } = {
        pending: 'bg-yellow-100 text-yellow-800',
        successful: 'bg-green-100 text-green-800',
        failed: 'bg-red-100 text-red-800',
        refunded: 'bg-blue-100 text-blue-800',
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
};

const getNotificationClass = (type: string): string => {
    const classes: { [key: string]: string } = {
        success: 'bg-green-100 text-green-800',
        error: 'bg-red-100 text-red-800',
        info: 'bg-blue-100 text-blue-800',
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
};

// Lifecycle hooks
onMounted(() => {
    loadCustomers();
    loadCustomerInfo();

    // Check Echo status
    setTimeout(() => {
        if ((window as any).Echo) {
            echoStatus.value = 'Echo available';
            console.log('Echo is available in component');
        } else {
            echoStatus.value = 'Echo not available';
            console.error('Echo is not available in component');
        }
    }, 1000);
});

onUnmounted(() => {
    if (echo.value) {
        echo.value.disconnect();
    }
});
</script>
