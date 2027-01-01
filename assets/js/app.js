document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.add-to-cart-btn');
    const badge = document.getElementById('nav-cart-count');
    const toast = document.getElementById('toast-alert');

    buttons.forEach(btn => {
        btn.addEventListener('click', async () => {
            const productId = btn.dataset.id;
            btn.disabled = true;
            try {
                const res = await fetch('api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', product_id: productId, quantity: 1 })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    if (badge) badge.textContent = data.cart_count;
                    if (toast) {
                        toast.textContent = data.message;
                        toast.classList.remove('d-none', 'alert-danger');
                        toast.classList.add('alert-success');
                        setTimeout(() => toast.classList.add('d-none'), 2500);
                    }
                } else {
                    alert(data.message || 'Could not add item');
                }
            } catch (err) {
                console.error(err);
            } finally {
                btn.disabled = false;
            }
        });
    });
});

function togglePaymentFields() {
    const selected = document.querySelector('input[name="payment_method"]:checked')?.value;
    document.querySelectorAll('.payment-panel').forEach(el => el.classList.add('d-none'));

    const map = {
        'UPI': 'panel-UPI',
        'Credit/Debit Card': 'panel-Card',
        'Net Banking': 'panel-NetBanking',
        'Wallet': 'panel-Wallet',
        'COD': 'panel-COD'
    };
    const targetId = map[selected];
    if (targetId) {
        document.getElementById(targetId)?.classList.remove('d-none');
    }
}
