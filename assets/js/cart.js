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
  const form = new FormData(this);
  const button = document.getElementById('checkoutBtn');
  button.disabled = true;
  button.textContent = 'Memproses pesanan...';

  try {
    const response = await fetch(appBase + '/api/order_create.php', { method: 'POST', body: form });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Pesanan gagal diproses.');
    window.open(result.whatsapp_url, '_blank', 'noopener,noreferrer');
    alert(`Pesanan ${result.order_code} berhasil disimpan.`);
  } catch (error) {
    const items = JSON.parse(document.getElementById('itemsInput').value || '[]');
    const lines = [];
    document.querySelectorAll('.quantity').forEach(control => {
      const qty = Number(control.querySelector('.qty-input').value) || 0;
      if (qty) lines.push(`${qty}× ${control.dataset.name}`);
    });
    const text = `Halo SATESEHAT, saya mau pesan: ${lines.join(', ')}. Total: ${document.getElementById('grandTotal').textContent}. Nama: ${form.get('customer_name')}. Antar ke: ${form.get('delivery_point')}. Pembayaran: ${form.get('payment_method')}.`;
    const whatsapp = document.querySelector('meta[name="satesehat-whatsapp"]')?.content || '6281234567890';
    if (items.length) window.open(`https://wa.me/${whatsapp}?text=${encodeURIComponent(text)}`, '_blank', 'noopener,noreferrer');
    alert(error.message + ' Pesanan tetap bisa dilanjutkan via WhatsApp.');
  } finally {
    refreshCart();
  }
});

document.getElementById('feedbackForm')?.addEventListener('submit', async function (event) {
  event.preventDefault();
  try {
    const response = await fetch(appBase + '/api/feedback_create.php', { method: 'POST', body: new FormData(this) });
    const result = await response.json();
    alert(result.message || 'Masukan dikirim.');
    if (response.ok) this.reset();
  } catch (error) {
    alert('Masukan gagal dikirim. Coba lagi ketika koneksi database tersedia.');
  }
});

refreshCart();
