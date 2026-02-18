import { ref, type Ref } from 'vue'

interface PayFastResponse {
    success: boolean
    type?: 'redirect' | 'onsite'
    uuid?: string
    process_url?: string
    form_data?: Record<string, string>
    transaction?: Record<string, any>
    transactions?: Record<string, any>[]
    error?: string
}

interface PaymentPayload {
    merchant_payment_id: string
    amount: number
    item_name: string
    item_description?: string
    customer?: {
        first_name?: string
        last_name?: string
        email?: string
        cell_number?: string
    }
    onsite?: boolean
    return_url?: string
    cancel_url?: string
    notify_url?: string
}

interface SubscriptionPayload {
    merchant_payment_id: string
    amount: number
    item_name: string
    subscription_type?: 1 | 2
    frequency?: 3 | 4 | 5 | 6
    cycles?: number
    billing_date?: string
    customer?: {
        first_name?: string
        last_name?: string
        email?: string
    }
    return_url?: string
    cancel_url?: string
    notify_url?: string
}

interface RefundPayload {
    payment_id: string
    amount: number
    reason?: string
}

export function usePayFast(baseUrl: string = '/api/payfast') {
    const loading: Ref<boolean> = ref(false)
    const error: Ref<string | null> = ref(null)
    const result: Ref<PayFastResponse | null> = ref(null)

    async function request(endpoint: string, options: RequestInit = {}): Promise<PayFastResponse | null> {
        loading.value = true
        error.value = null
        result.value = null

        try {
            const response = await fetch(`${baseUrl}${endpoint}`, {
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...getXsrfHeaders(),
                    ...options.headers,
                },
                credentials: 'same-origin',
                ...options,
            })

            const data: PayFastResponse = await response.json()

            if (!response.ok || !data.success) {
                error.value = data.error || `Request failed with status ${response.status}`
                return null
            }

            result.value = data
            return data
        } catch (e) {
            error.value = e instanceof Error ? e.message : 'An unexpected error occurred'
            return null
        } finally {
            loading.value = false
        }
    }

    async function initiatePayment(payload: PaymentPayload): Promise<PayFastResponse | null> {
        return request('/initiate', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }

    async function initiateSubscription(payload: SubscriptionPayload): Promise<PayFastResponse | null> {
        return request('/subscription', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }

    async function checkStatus(paymentId: string): Promise<PayFastResponse | null> {
        return request(`/transaction/${paymentId}`)
    }

    async function processRefund(payload: RefundPayload): Promise<PayFastResponse | null> {
        return request('/refund', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }

    async function fetchHistory(from: string, to: string, offset = 0, limit = 100): Promise<PayFastResponse | null> {
        const params = new URLSearchParams({ from, to, offset: String(offset), limit: String(limit) })
        return request(`/history?${params}`)
    }

    /**
     * Submit a PayFast redirect form programmatically.
     */
    function submitRedirectForm(processUrl: string, formData: Record<string, string>): void {
        const form = document.createElement('form')
        form.method = 'POST'
        form.action = processUrl
        form.style.display = 'none'

        for (const [key, value] of Object.entries(formData)) {
            const input = document.createElement('input')
            input.type = 'hidden'
            input.name = key
            input.value = value
            form.appendChild(input)
        }

        document.body.appendChild(form)
        form.submit()
    }

    return {
        loading,
        error,
        result,
        initiatePayment,
        initiateSubscription,
        checkStatus,
        processRefund,
        fetchHistory,
        submitRedirectForm,
    }
}

function getXsrfHeaders(): Record<string, string> {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        ?? getCookie('XSRF-TOKEN')

    return token ? { 'X-CSRF-TOKEN': token } : {}
}

function getCookie(name: string): string | null {
    const match = document.cookie.match(new RegExp(`(^| )${name}=([^;]+)`))
    return match ? decodeURIComponent(match[2]) : null
}
