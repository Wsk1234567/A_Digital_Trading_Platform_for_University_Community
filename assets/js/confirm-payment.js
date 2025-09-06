document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('.confirm-container');
  const itemId = container?.dataset.itemId;
  const sellerId = container?.dataset.sellerId;
  const orderId = container?.dataset.orderId;
  const amount = container?.dataset.amount;

  const step1 = document.getElementById('step-1');
  const step2 = document.getElementById('step-2');
  const to2 = document.getElementById('to-step-2');
  const backTo1 = document.getElementById('back-to-1');

  const modal = document.getElementById('password-modal');
  const openPwd = document.getElementById('open-password-modal');
  const cancelPwd = document.getElementById('cancel-password');
  const confirmPaymentBtn = document.getElementById('confirm-payment');
  const passwordInput = document.getElementById('payment-password');
  const togglePassword = document.getElementById('toggle-password');

  const steps = document.querySelectorAll('.stepper .step');

  function setActiveStep(n) {
    steps.forEach((s, idx) => {
      if (idx === n - 1) s.classList.add('active'); else s.classList.remove('active');
    });
    const cc = document.querySelector('.confirm-container');
    if (cc) {
      if (n === 2) cc.classList.add('step-2'); else cc.classList.remove('step-2');
    }
  }

  to2?.addEventListener('click', () => {
    step1.classList.remove('active');
    step2.classList.add('active');
    setActiveStep(2);
  });

  backTo1?.addEventListener('click', () => {
    step2.classList.remove('active');
    step1.classList.add('active');
    setActiveStep(1);
  });

  openPwd?.addEventListener('click', () => {
    modal.style.display = 'flex';
    passwordInput.value = '';
    passwordInput.focus();
  });
  cancelPwd?.addEventListener('click', () => { modal.style.display = 'none'; });
  window.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

  togglePassword?.addEventListener('click', () => {
    const isPwd = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isPwd ? 'text' : 'password');
    togglePassword.innerHTML = isPwd ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
  });

  confirmPaymentBtn?.addEventListener('click', async () => {
    const pwd = passwordInput.value.trim();
    if (!pwd) { alert('Please enter your password'); return; }
    confirmPaymentBtn.disabled = true;
    confirmPaymentBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    try {
      const form = new FormData();
      form.append('order_id', orderId);
      form.append('item_id', itemId);
      form.append('seller_id', sellerId);
      form.append('amount', amount);
      form.append('password', pwd);

      const res = await fetch('process/confirm_payment.php', { method: 'POST', body: form });
      const data = await res.json();
      if (data.success) {
        // Update navbar wallet immediately if available
        if (data.new_balance !== undefined) {
          const walletAmount = document.getElementById('wallet-amount');
          if (walletAmount) walletAmount.textContent = data.new_balance;
          window.walletAmountData = data.new_balance;
        }
        window.location.href = `thank-you.php?order_id=${encodeURIComponent(orderId)}&seller_id=${encodeURIComponent(sellerId)}`;
      } else {
        alert(data.message || 'Payment failed');
        confirmPaymentBtn.disabled = false;
        confirmPaymentBtn.innerHTML = 'Confirm Payment';
      }
    } catch (e) {
      console.error(e);
      alert('Payment failed. Please try again.');
      confirmPaymentBtn.disabled = false;
      confirmPaymentBtn.innerHTML = 'Confirm Payment';
    }
  });
});

