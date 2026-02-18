import { useState, useCallback } from 'react'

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
    const [loading, setLoading] = useState(false)
    const [error, setError] = useState<string | null>(null)
    const [result, setResult] = useState<PayFastResponse | null>(null)

    const request = useCallback(async (endpoint: string, options: RequestInit = {}): Promise<PayFastResponse | null> => {
        setLoading(true)
        setError(null)
        setResult(null)

        try {
            const response = await fetch(`${baseUrl}${endpoint}`, {
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...getXsrfHeaders(),
                    ...(options.headers as Record<string, string> || {}),
                },
                credentials: 'same-origin',
                ...options,
            })

            const data: PayFastResponse = await response.json()

            if (!response.ok || !data.success) {
                const errorMsg = data.error || `Request failed with status ${response.status}`
                setError(errorMsg)
                return null
            }

            setResult(data)
            return data
        } catch (e) {
            const errorMsg = e instanceof Error ? e.message : 'An unexpected error occurred'
            setError(errorMsg)
            return null
        } finally {
            setLoading(false)
        }
    }, [baseUrl])

    const initiatePayment = useCallback(async (payload: PaymentPayload): Promise<PayFastResponse | null> => {
        return request('/initiate', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }, [request])

    const initiateSubscription = useCallback(async (payload: SubscriptionPayload): Promise<PayFastResponse | null> => {
        return request('/subscription', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }, [request])

    const checkStatus = useCallback(async (paymentId: string): Promise<PayFastResponse | null> => {
        return request(`/transaction/${paymentId}`)
    }, [request])

    const processRefund = useCallback(async (payload: RefundPayload): Promise<PayFastResponse | null> => {
        return request('/refund', {
            method: 'POST',
            body: JSON.stringify(payload),
        })
    }, [request])

    const fetchHistory = useCallback(async (from: string, to: string, offset = 0, limit = 100): Promise<PayFastResponse | null> => {
        const params = new URLSearchParams({ from, to, offset: String(offset), limit: String(limit) })
        return request(`/history?${params}`)
    }, [request])

    /**
     * Submit a PayFast redirect form programmatically.
     */
    const submitRedirectForm = useCallback((processUrl: string, formData: Record<string, string>): void => {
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
    }, [])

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
    const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    if (metaToken) return { 'X-CSRF-TOKEN': metaToken }

    const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/)
    if (match) return { 'X-XSRF-TOKEN': decodeURIComponent(match[2]) }

    return {}
}
