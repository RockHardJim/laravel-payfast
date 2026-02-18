import React, { useRef, useEffect } from 'react'
import { usePayFast } from './usePayFast'

interface PayFastSubscriptionProps {
    amount: number
    itemName: string
    paymentId: string
    subscriptionType?: 1 | 2
    frequency?: 3 | 4 | 5 | 6
    cycles?: number
    billingDate?: string
    customer?: {
        firstName?: string
        lastName?: string
        email?: string
    }
    autoInitiate?: boolean
    submitText?: string
    returnUrl?: string
    cancelUrl?: string
    notifyUrl?: string
    onSuccess?: (data: any) => void
    onError?: (error: string) => void
    onInitiated?: (data: any) => void
    children?: React.ReactNode
}

export function PayFastSubscription({
    amount,
    itemName,
    paymentId,
    subscriptionType = 1,
    frequency = 3,
    cycles = 0,
    billingDate,
    customer,
    autoInitiate = false,
    submitText = 'Subscribe Now',
    returnUrl,
    cancelUrl,
    notifyUrl,
    onSuccess,
    onError,
    onInitiated,
    children,
}: PayFastSubscriptionProps) {
    const formRef = useRef<HTMLFormElement>(null)
    const { initiateSubscription, loading, error } = usePayFast()

    const [formData, setFormData] = React.useState<Record<string, string> | null>(null)
    const [processUrl, setProcessUrl] = React.useState('')

    async function initiate() {
        const response = await initiateSubscription({
            merchant_payment_id: paymentId,
            amount,
            item_name: itemName,
            subscription_type: subscriptionType,
            frequency,
            cycles,
            billing_date: billingDate,
            customer: customer
                ? {
                    first_name: customer.firstName,
                    last_name: customer.lastName,
                    email: customer.email,
                }
                : undefined,
            return_url: returnUrl,
            cancel_url: cancelUrl,
            notify_url: notifyUrl,
        })

        if (!response) return

        setFormData(response.form_data ?? null)
        setProcessUrl(response.process_url ?? '')
        onInitiated?.(response)
    }

    useEffect(() => {
        if (error) onError?.(error)
    }, [error])

    useEffect(() => {
        if (autoInitiate) initiate()
    }, [])

    if (loading && !formData) {
        return <div className="payfast-loading">Preparing subscription...</div>
    }

    if (error) {
        return <div className="payfast-error">{error}</div>
    }

    if (formData) {
        return (
            <form ref={formRef} action={processUrl} method="POST">
                {Object.entries(formData).map(([name, value]) => (
                    <input key={name} type="hidden" name={name} value={value} />
                ))}
                {children || (
                    <button type="submit" disabled={loading}>
                        {loading ? 'Processing...' : submitText}
                    </button>
                )}
            </form>
        )
    }

    return (
        <div className="payfast-subscription">
            <button onClick={initiate} disabled={loading}>
                {loading ? 'Loading...' : submitText}
            </button>
        </div>
    )
}

export default PayFastSubscription
