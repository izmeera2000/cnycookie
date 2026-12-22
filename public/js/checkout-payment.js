document.addEventListener('DOMContentLoaded', () => {
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const proofPanel = document.getElementById('duitnow-online-proof');
    const proofInput = document.getElementById('payment_proof');

    if (!proofPanel || !proofInput || paymentMethods.length === 0) {
        return;
    }

    const updateProofPanel = () => {
        const isOnline = document.querySelector('input[name="payment_method"]:checked')?.value === 'duitnow_online';
        proofPanel.hidden = !isOnline;
        proofInput.required = isOnline;
    };

    paymentMethods.forEach((input) => input.addEventListener('change', updateProofPanel));
    updateProofPanel();
});
