// ============================================================
// Turq Café — Admin JavaScript
// ============================================================

// ── Live Clock ────────────────────────────────────────────
function updateClock() {
  const el = document.getElementById('adminTime');
  if (!el) return;
  el.textContent = new Date().toLocaleString('en-PH', {
    month: 'short', day: 'numeric', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  });
}
setInterval(updateClock, 1000);
updateClock();

// ── Modal ─────────────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('open'); m.querySelector('input, select, textarea')?.focus(); }
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) overlay.classList.remove('open');
  });
});

// ── Order Status Update ───────────────────────────────────
function updateOrderStatus(orderId, status) {
  fetch('/torki_cafe/api/update_order_status.php', {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id: orderId, status })
  })
  .then(r => {
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  })
  .then(data => {
    if (data.success) {
      location.reload();
    } else {
      alert('Error: ' + (data.message || 'Could not update status.'));
      if (data.message && data.message.includes('automatically cancelled')) {
        location.reload();
      }
    }
  })
  .catch(err => alert('Request failed: ' + err.message + '\nPlease make sure you are logged in.'));
}

// ── Delete Confirm ────────────────────────────────────────
function confirmDelete(msg, formId) {
  if (confirm(msg || 'Are you sure you want to delete this record?')) {
    document.getElementById(formId)?.submit();
  }
}

// ── Toggle Availability (Product) ────────────────────────
function toggleAvailability(productId, current) {
  const newVal = current ? 0 : 1;
  fetch('/torki_cafe/api/toggle_product.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ product_id: productId, is_available: newVal })
  })
  .then(r => r.json())
  .then(data => { if (data.success) location.reload(); });
}

// ── Stock Update Form ─────────────────────────────────────
function openStockModal(id, name, stock, unit) {
  document.getElementById('stockIngredientId').value   = id;
  document.getElementById('stockIngredientName').textContent = name;
  document.getElementById('stockCurrentVal').textContent    = stock + ' ' + unit;
  document.getElementById('stockAdjustAmt').value = '';
  openModal('stockModal');
}

// ── Sales Chart (Chart.js) ────────────────────────────────
function initSalesChart(labels, values) {
  const ctx = document.getElementById('salesChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Sales (₱)',
        data: values,
        borderColor: '#14B8A6',
        backgroundColor: 'rgba(20,184,166,0.12)',
        borderWidth: 2.5,
        pointBackgroundColor: '#14B8A6',
        pointRadius: 5,
        pointHoverRadius: 7,
        tension: 0.4,
        fill: true,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#131C2E',
          borderColor: 'rgba(255,255,255,0.1)',
          borderWidth: 1,
          titleColor: '#E2E8F0',
          bodyColor: '#94A3B8',
          callbacks: {
            label: ctx => '₱' + parseFloat(ctx.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 })
          }
        }
      },
      scales: {
        x: {
          grid: { color: 'rgba(255,255,255,0.05)' },
          ticks: { color: '#64748B', font: { size: 12 } }
        },
        y: {
          grid: { color: 'rgba(255,255,255,0.05)' },
          ticks: {
            color: '#64748B',
            font: { size: 12 },
            callback: v => '₱' + v.toLocaleString()
          }
        }
      }
    }
  });
}

// ── Category Doughnut Chart ───────────────────────────────
function initCategoryChart(labels, values) {
  const ctx = document.getElementById('categoryChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: ['#14B8A6','#F59E0B','#8B5CF6','#EF4444','#10B981'],
        borderWidth: 0,
        hoverOffset: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '70%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { color: '#94A3B8', padding: 14, font: { size: 12 } }
        }
      }
    }
  });
}

// ── Edit Product Modal ────────────────────────────────────
function openEditProduct(data) {
  for (const [key, val] of Object.entries(data)) {
    const el = document.getElementById('edit_' + key);
    if (el) el.value = val;
  }
  openModal('editProductModal');
}

// ── Edit Employee Modal ───────────────────────────────────
function openEditEmployee(data) {
  for (const [key, val] of Object.entries(data)) {
    const el = document.getElementById('editEmp_' + key);
    if (el) el.value = val;
  }
  openModal('editEmployeeModal');
}

// ── Sidebar Toggle (mobile) ───────────────────────────────
const menuToggle = document.getElementById('menuToggle');
const sidebar    = document.querySelector('.sidebar');
if (menuToggle && sidebar) {
  menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
}

// ── Auto-dismiss alerts ───────────────────────────────────
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => el.style.display = 'none', 5000);
});

// ── Search filter (tables) ────────────────────────────────
const searchInput = document.getElementById('tableSearch');
if (searchInput) {
  searchInput.addEventListener('input', () => {
    const q = searchInput.value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ── Reports Period Change ─────────────────────────────────
const periodSelect = document.getElementById('reportPeriod');
if (periodSelect) {
  periodSelect.addEventListener('change', () => {
    window.location.href = '/torki_cafe/admin/reports.php?period=' + periodSelect.value;
  });
}
