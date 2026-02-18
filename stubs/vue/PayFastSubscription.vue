<template>
    <div class="payfast-subscription">
        <!-- Subscription Form -->
        <form
            v-if="formData"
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
                    {{ loading ? 'Processing...' : (submitText || 'Subscribe Now') }}
                </button>
            </slot>
        </form>

        <!-- Loading State -->
        <div v-if="loading && !formData" class="payfast-loading">
            <slot name="loading">
                <p>Preparing subscription...</p>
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
}

const props = withDefaults(defineProps<Props>(), {
    subscriptionType: 1,
    frequency: 3,
    cycles: 0,
    autoInitiate: false,
})

const emit = defineEmits<{
    success: [data: any]
    error: [error: string]
    initiated: [data: any]
}>()

const formRef = ref<HTMLFormElement | null>(null)
const { initiateSubscription, loading, error, result } = usePayFast()

const formData = ref<Record<string, string> | null>(null)
const processUrl = ref('')

async function initiate() {
    const response = await initiateSubscription({
        merchant_payment_id: props.paymentId,
        amount: props.amount,
        item_name: props.itemName,
        subscription_type: props.subscriptionType,
        frequency: props.frequency,
        cycles: props.cycles,
        billing_date: props.billingDate,
        customer: props.customer ? {
            first_name: props.customer.firstName,
            last_name: props.customer.lastName,
            email: props.customer.email,
        } : undefined,
        return_url: props.returnUrl,
        cancel_url: props.cancelUrl,
        notify_url: props.notifyUrl,
    })

    if (!response) return

    formData.value = response.form_data
    processUrl.value = response.process_url
    emit('initiated', response)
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
