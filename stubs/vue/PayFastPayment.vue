<template>
    <div class="payfast-payment">
        <!-- Redirect Payment Form -->
        <form
            v-if="!onsite && formData"
            ref="formRef"
            :action="processUrl"
            method="POST"
            @submit="handleSubmit"
        >
            <input
                v-for="(value, name) in formData"
                :key="name"
                type="hidden"
                :name="name"
                :value="value"
            />
            <slot name="button" :loading="loading" :submit="submitForm">
                <button type="submit" :disabled="loading" class="payfast-btn">
                    {{ loading ? 'Processing...' : (submitText || 'Pay Now') }}
                </button>
            </slot>
        </form>

        <!-- Onsite Payment Container -->
        <div v-if="onsite" id="payfast-onsite-modal"></div>

        <!-- Loading State -->
        <div v-if="loading && !formData" class="payfast-loading">
            <slot name="loading">
                <p>Preparing payment...</p>
            </slot>
        </div>

        <!-- Error State -->
        <div v-if="error" class="payfast-error">
            <slot name="error" :error="error">
                <p>{{ error }}</p>
            </slot>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import { usePayFast } from './usePayFast'

interface Props {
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
}

const props = withDefaults(defineProps<Props>(), {
    onsite: false,
    autoInitiate: false,
})

const emit = defineEmits<{
    success: [data: any]
    cancelled: []
    error: [error: string]
    initiated: [data: any]
}>()

const formRef = ref<HTMLFormElement | null>(null)
const { initiatePayment, loading, error, result } = usePayFast()

const formData = ref<Record<string, string> | null>(null)
const processUrl = ref('')

async function initiate() {
    const response = await initiatePayment({
        merchant_payment_id: props.paymentId,
        amount: props.amount,
        item_name: props.itemName,
        customer: props.customer ? {
            first_name: props.customer.firstName,
            last_name: props.customer.lastName,
            email: props.customer.email,
            cell_number: props.customer.cellNumber,
        } : undefined,
        onsite: props.onsite,
        return_url: props.returnUrl,
        cancel_url: props.cancelUrl,
        notify_url: props.notifyUrl,
    })

    if (!response) return

    if (response.type === 'onsite' && response.uuid) {
        launchOnsitePayment(response.uuid)
    } else if (response.type === 'redirect') {
        formData.value = response.form_data
        processUrl.value = response.process_url
        emit('initiated', response)
    }
}

function launchOnsitePayment(uuid: string) {
    if (typeof window !== 'undefined' && (window as any).payfast_do_onsite_payment) {
        ;(window as any).payfast_do_onsite_payment(
            { uuid },
            (result: boolean) => {
                if (result) {
                    emit('success', { uuid })
                } else {
                    emit('cancelled')
                }
            }
        )
    }
}

function submitForm() {
    formRef.value?.submit()
}

function handleSubmit() {
    emit('initiated', formData.value)
}

watch(error, (err) => {
    if (err) emit('error', err)
})

onMounted(() => {
    if (props.autoInitiate) {
        initiate()
    }
})

defineExpose({ initiate, submitForm })
</script>
