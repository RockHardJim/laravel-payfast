<form method="POST" action="{{ $processUrl }}" id="payfast-payment-form" {{ $attributes }}>
    @foreach($formData as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    @if(!$autoSubmit)
        <button type="submit">
            {{ $submitText ?? 'Pay Now' }}
        </button>
    @endif
</form>

@if($autoSubmit)
<script>
    document.getElementById('payfast-payment-form').submit();
</script>
@endif
