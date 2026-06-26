// =============================================
//  FindIt — Smart Lost & Found JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', () => {
  initImageUpload();
  initAnimations();
  autoCloseNotification();
});

// ---- Image Upload Preview ----
function initImageUpload() {
  const zone = document.getElementById('uploadZone');
  const input = document.getElementById('imageInput');
  const preview = document.getElementById('imagePreview');
  const placeholder = document.getElementById('uploadPlaceholder');
  if (!zone) return;

  input?.addEventListener('change', e => showPreview(e.target.files[0]));

  zone.addEventListener('dragover', e => {
    e.preventDefault();
    zone.classList.add('drag-over');
  });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file && input) {
      const dt = new DataTransfer();
      dt.items.add(file);
      input.files = dt.files;
      showPreview(file);
    }
  });

  function showPreview(file) {
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = e => {
      if (preview && placeholder) {
        preview.src = e.target.result;
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
      }
    };
    reader.readAsDataURL(file);
  }
}

// ---- Claim Modal ----
function openClaimModal(id, name, type) {
  const modal = document.getElementById('claimModal');
  const itemIdInput = document.getElementById('claimItemId');
  const subtitle = document.getElementById('claimSubtitle');
  if (!modal) return;

  if (itemIdInput) itemIdInput.value = id;
  if (subtitle) {
    const action = type === 'lost' ? 'found' : 'claiming ownership of';
    subtitle.textContent = `You're ${action}: "${name}"`;
  }

  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeClaimModal() {
  const modal = document.getElementById('claimModal');
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
}

// Close modal on overlay click
document.getElementById('claimModal')?.addEventListener('click', function(e) {
  if (e.target === this) closeClaimModal();
});

// Close on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeClaimModal();
});

// ---- Staggered card animations ----
function initAnimations() {
  const cards = document.querySelectorAll('.item-card');
  cards.forEach((card, i) => {
    card.style.animationDelay = `${i * 60}ms`;
  });
}

// ---- Auto close notification ----
function autoCloseNotification() {
  const notif = document.querySelector('.notification');
  if (notif) {
    setTimeout(() => {
      notif.style.transition = 'opacity 0.5s';
      notif.style.opacity = '0';
      setTimeout(() => notif.remove(), 500);
    }, 5000);
  }
}

// ---- Form validation enhancement ----
document.querySelectorAll('.report-form').forEach(form => {
  form.addEventListener('submit', function(e) {
    const btn = this.querySelector('.submit-btn');
    if (btn) {
      btn.innerHTML = '<span style="opacity:0.7">Submitting...</span>';
      btn.disabled = true;
    }
  });
});

// ---- Search input live clear ----
const searchInput = document.querySelector('.search-input');
if (searchInput) {
  searchInput.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      searchInput.value = '';
      searchInput.blur();
    }
  });
}
