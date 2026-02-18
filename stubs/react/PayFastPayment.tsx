import React, { useRef, useEffect } from 'react'
import { usePayFast } from './usePayFast'

interface PayFastPaymentProps {
    amount: number
    itemName: string
    paymentId: string
    customer?: {
        firstName?: string
        lastName?: string
        email?: string
        cellNumber?: string
    }
    onsite?: boolean
    autoInitiate?: boolean
    submitText?: string
    returnUrl?: string
    cancelUrl?: string
    notifyUrl?: string
    onSuccess?: (data: any) => void
    onCancelled?: () => void
    onError?: (error: string) => void
    onInitiated?: (data: any) => void
    children?: React.ReactNode
}

export function PayFastPayment({
    amount,
    itemName,
    paymentId,
    customer,
    onsite = false,
    autoInitiate = false,
    submitText = 'Pay Now',
    returnUrl,
    cancelUrl,
    notifyUrl,
    onSuccess,
    onCancelled,
    onError,
    onInitiated,
    children,
}: PayFastPaymentProps) {
    const formRef = useRef<HTMLFormElement>(null)
    const { initiatePayment, loading, error, result } = usePayFast()

    const [formData, setFormData] = React.useState<Record<string, string> | null>(null)
    const [processUrl, setProcessUrl] = React.useState('')

    async function initiate() {
        const response = await initiatePayment({
            merchant_payment_id: paymentId,
            amount,
            item_name: itemName,
            customer: customer
                ? {
                    first_name: customer.firstName,
                    last_name: customer.lastName,
                    email: customer.email,
                    cell_number: customer.cellNumber,
                }
                : undefined,
            onsite,
            return_url: returnUrl,
            cancel_url: cancelUrl,
            notify_url: notifyUrl,
        })

        if (!response) return

        if (response.type === 'onsite' && response.uuid) {
            launchOnsitePayment(response.uuid)
        } else if (response.type === 'redirect') {
            setFormData(response.form_data ?? null)
            setProcessUrl(response.process_url ?? '')
            onInitiated?.(response)
        }
    }

    function launchOnsitePayment(uuid: string) {
        if (typeof window !== 'undefined' && (window as any).payfast_do_onsite_payment) {
            ;(window as any).payfast_do_onsite_payment(
                { uuid },
                (result: boolean) => {
                    if (result) {
                        onSuccess?.({ uuid })
                    } else {
                        onCancelled?.()
                    }
                }
            )
        }
    }

    useEffect(() => {
        if (error) onError?.(error)
    }, [error])

    useEffect(() => {
        if (autoInitiate) initiate()
    }, [])

    if (loading && !formData) {
        return <div className="payfast-loading">Preparing payment...</div>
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
        <div className="payfast-payment">
            <button onClick={initiate} disabled={loading}>
                {loading ? 'Loading...' : submitText}
            </button>
        </div>
    )
}

export default PayFastPayment
