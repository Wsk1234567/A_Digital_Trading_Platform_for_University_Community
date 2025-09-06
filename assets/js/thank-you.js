document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('.ty-container');
  const orderId = container?.dataset.orderId;
  const sellerId = container?.dataset.sellerId;
  const itemId = container?.dataset.itemId;
  const stars = document.querySelectorAll('#stars i');
  const feedback = document.getElementById('feedback');
  const submit = document.getElementById('submit-rating');

  let rating = 0;

  function renderStars() {
    stars.forEach((s, idx) => {
      if (idx < rating) { s.classList.remove('far'); s.classList.add('fas'); }
      else { s.classList.remove('fas'); s.classList.add('far'); }
    });
  }

  stars.forEach(s => {
    s.addEventListener('click', () => { rating = Number(s.dataset.value); renderStars(); });
  });

  submit.addEventListener('click', async () => {
    if (rating === 0) { alert('Please select a star rating'); return; }
    submit.disabled = true; submit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    try {
      const form = new FormData();
      form.append('order_id', orderId);
      form.append('seller_id', sellerId);
      form.append('item_id', itemId);
      form.append('rating', String(rating));
      form.append('feedback', feedback.value.trim());

      const res = await fetch('process/submit_rating.php', { method: 'POST', body: form });
      const data = await res.json();
      if (data.success) {
        alert('Thank you for your feedback!');
        window.location.href = 'orders_history.php';
      } else {
        alert(data.message || 'Failed to submit rating');
        submit.disabled = false; submit.innerHTML = 'Submit';
      }
    } catch (e) {
      console.error(e); alert('Failed to submit rating');
      submit.disabled = false; submit.innerHTML = 'Submit';
    }
  });
});

