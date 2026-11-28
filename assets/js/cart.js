const appBase = (document.querySelector('meta[name="satesehat-base"]')?.content || '').replace(/\/$/, '');
const quantities = {};
const rupiah = amount => 'Rp' + Number(amount).toLocaleString('id-ID');

function refreshCart() {
  const summary = document.getElementById('cartSummary');
  const grandTotal = document.getElementById('grandTotal');
  const checkout = document.getElementById('checkoutBtn');
  const itemsInput = document.getElementById('itemsInput');
  let total = 0;
  let count = 0;
  let html = '';
  const payload = [];

  document.querySelectorAll('.quantity').forEach(control => {
    const id = control.dataset.id;
    const qty = Number(control.querySelector('.qty-input').value) || 0;
    const price = Number(control.dataset.price);
    const name = control.dataset.name;
    quantities[id] = qty;
    if (qty > 0) {
      const subtotal = qty * price;
      total += subtotal;
      count += qty;
      html += `<div class="cart-item"><span>${qty}× ${name}</span><b>${rupiah(subtotal)}</b></div>`;
      payload.push({ id: Number(id), qty });
    }
  });

  summary.innerHTML = html || '<p>Belum ada produk dipilih.</p>';
  grandTotal.textContent = rupiah(total);
  itemsInput.value = JSON.stringify(payload);
  checkout.disabled = count === 0;
}

let checkoutKey = crypto.randomUUID?.() || ('SSH-' + Date.now() + '-' + Math.random().toString(36).slice(2));

function resetCheckout() {
  document.querySelectorAll('.quantity input').forEach(input => { input.value = 0; });
  checkoutKey = crypto.randomUUID?.() || ('SSH-' + Date.now() + '-' + Math.random().toString(36).slice(2));
  refreshCart();
}

document.querySelectorAll('.quantity').forEach(control => {
  const input = control.querySelector('.qty-input');
  control.querySelector('.qty-plus').addEventListener('click', () => {
    input.value = Math.min(99, (Number(input.value) || 0) + 1);
    refreshCart();
  });
  control.querySelector('.qty-minus').addEventListener('click', () => {
    input.value = Math.max(0, (Number(input.value) || 0) - 1);
    refreshCart();
  });
  input.addEventListener('input', refreshCart);
});

document.getElementById('orderForm')?.addEventListener('submit', async function (event) {
  event.preventDefault();
  if (!this.checkValidity()) {
    this.reportValidity();
    return;
  }

  const form = new FormData(this);
  form.set('idempotency_key', checkoutKey);
  const button = document.getElementById('checkoutBtn');
  const originalText = button.textContent;
  button.disabled = true;
  button.textContent = 'Memproses pesanan...';

  try {
    const response = await fetch(appBase + '/api/order_create.php', { method: 'POST', body: form });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Pesanan gagal diproses.');

    const notice = document.createElement('div');
    notice.className = 'checkout-notice';
    notice.innerHTML = `<b>Pesanan ${result.order_code} tersimpan.</b><span>Silakan lanjutkan konfirmasi melalui WhatsApp.</span>`;
    this.prepend(notice);

    window.open(result.whatsapp_url, '_blank', 'noopener,noreferrer');
    resetCheckout();
  } catch (error) {
    let notice = this.querySelector('.checkout-notice');
    if (!notice) {
      notice = document.createElement('div');
      notice.className = 'checkout-notice';
      this.prepend(notice);
    }
    notice.innerHTML = `<b>Pesanan belum dapat diproses.</b><span>${error.message}</span>`;
  } finally {
    button.textContent = originalText;
    refreshCart();
  }
});

document.getElementById('feedbackForm')?.addEventListener('submit', async function (event) {
  event.preventDefault();

  try {
    const response = await fetch(appBase + '/api/feedback_create.php', { method: 'POST', body: new FormData(this) });
    const result = await response.json();
    let notice = this.querySelector('.feedback-notice');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'feedback-notice';
      notice.setAttribute('role', 'status');
      this.append(notice);
    }
    notice.textContent = result.message || 'Masukan dikirim.';
    notice.classList.toggle('error', !response.ok);
    if (response.ok) this.reset();
  } catch (error) {
    let notice = this.querySelector('.feedback-notice');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'feedback-notice error';
      notice.setAttribute('role', 'alert');
      this.append(notice);
    }
    notice.textContent = 'Masukan gagal dikirim. Coba lagi ketika koneksi database tersedia.';
  }
});

document.getElementById('trackingForm')?.addEventListener('submit', async function (event) {
  event.preventDefault();
  const result = document.getElementById('trackingResult');
  const form = new URLSearchParams(new FormData(this));
  result.textContent = 'Memuat status pesanan...';

  try {
    const response = await fetch(appBase + '/api/order_lookup.php?' + form.toString());
    const payload = await response.json();
    if (!response.ok) throw new Error(payload.message || 'Status pesanan tidak ditemukan.');

    const order = payload.order;
    const items = order.items.map(item => `${item.qty}× ${item.name}`).join(', ');
    const stages=['Baru','Diproses','Selesai'];
    const currentIndex=stages.indexOf(order.status);
    const cancelled=order.status==='Dibatalkan';
    const timeline=cancelled
      ? '<div class="timeline cancelled"><span>Pesanan dibatalkan</span></div>'
      : `<div class="timeline">${stages.map((stage,index)=>`<div class="timeline-step ${index<currentIndex?'done':index===currentIndex?'active':''}"><span>${index<currentIndex?'✓':index+1}</span><small>${stage==='Baru'?'Diterima':stage==='Diproses'?'Diproses':'Selesai'}</small></div>`).join('')}</div>`;
    const whatsapp=document.querySelector('meta[name="satesehat-whatsapp"]')?.content||'';
    result.innerHTML=`<div class="tracking-card"><div class="tracking-card-head"><div><span class="tracking-label">Kode pesanan</span><b>${order.code}</b></div><span class="tracking-status status-${order.status.toLowerCase()}">${order.status}</span></div>${timeline}<div class="tracking-summary"><div><span>Produk</span><p>${items}</p></div><div><span>Total</span><b>${rupiah(order.total)}</b></div><div><span>Pembayaran</span><b>${order.payment_status}</b></div></div><a class="tracking-help" href="https://wa.me/${whatsapp}" target="_blank" rel="noopener">Butuh bantuan? Hubungi WhatsApp</a></div>`;
  } catch (error) {
    result.innerHTML = `<p class="tracking-error">${error.message}</p>`;
  }
});

refreshCart();
