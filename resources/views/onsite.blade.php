<div id="payfast-onsite-container" {{ $attributes }}>
    <div id="payfast-onsite-loading">
        <p>{{ $submitText ?? 'Loading payment...' }}</p>
    </div>
</div>

<script src="{{ config('payfast.testing')
    ? 'https://sandbox.payfast.co.za/onsite/engine.js'
    : 'https://www.payfast.co.za/onsite/engine.js' }}">
</script>

<script>
    (function() {
        const formData = @json($formData);
        const processUrl = @json($processUrl);

        // Create and submit hidden form to get UUID
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = processUrl;
        form.style.display = 'none';

        for (const [key, value] of Object.entries(formData)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            form.appendChild(input);
        }

        // Use fetch to get the UUID for onsite payment
        fetch(processUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(formData).toString(),
        })
        .then(response => response.json())
        .then(data => {
            if (data.uuid) {
                window.payfast_do_onsite_payment({
                    uuid: data.uuid,
                }, function(result) {
                    if (result === true) {
                        document.dispatchEvent(new CustomEvent('payfast:success', { detail: formData }));
                    } else {
                        document.dispatchEvent(new CustomEvent('payfast:cancelled', { detail: formData }));
                    }
                });
            }
        })
        .catch(error => {
            document.dispatchEvent(new CustomEvent('payfast:error', { detail: { error: error.message } }));
        });
    })();
</script>
