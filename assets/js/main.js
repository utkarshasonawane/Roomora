/**
 * ROOMORA - Core Client Interactions
 * Mobile Nav, Wishlist AJAX, Compare Tool, Toast, Lightbox, FAQ
 */

document.addEventListener('DOMContentLoaded', () => {
    // Mobile nav toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            mainNav.classList.toggle('open');
        });
    }

    // FAQ accordion
    document.querySelectorAll('.faq-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.parentElement.classList.toggle('open');
        });
    });

    // Initialize compare state
    RoomoraCompare.syncUI();
});

function showToast(message) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => {
        el.remove();
    }, 3200);
}

const RoomoraWishlist = {
    async toggle(propertyId, btnEl) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const res = await fetch('api/wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ property_id: propertyId })
            });
            const data = await res.json();
            if (res.status === 401) {
                showToast('Please log in as a student to save stays.');
                setTimeout(() => { window.location.href = 'login.php'; }, 900);
                return;
            }
            if (data.success) {
                if (btnEl) {
                    btnEl.classList.toggle('active', data.saved);
                }
                showToast(data.saved ? 'Saved to your wishlist!' : 'Removed from wishlist.');
            } else {
                showToast(data.message || 'Could not update wishlist.');
            }
        } catch (err) {
            showToast('Network error updating wishlist.');
        }
    }
};

const RoomoraCompare = {
    KEY: 'roomora_compare_ids',
    getIds() {
        try {
            const raw = localStorage.getItem(this.KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr.map(Number).filter(Boolean) : [];
        } catch {
            return [];
        }
    },
    saveIds(ids) {
        localStorage.setItem(this.KEY, JSON.stringify(ids.slice(0, 3)));
        this.syncUI();
    },
    toggle(id) {
        let ids = this.getIds();
        if (ids.includes(id)) {
            ids = ids.filter(x => x !== id);
            showToast('Removed from comparison.');
        } else {
            if (ids.length >= 3) {
                showToast('You can compare up to 3 properties at a time.');
                this.syncUI();
                return;
            }
            ids.push(id);
            showToast('Added to comparison.');
        }
        this.saveIds(ids);
    },
    clear() {
        localStorage.removeItem(this.KEY);
        this.syncUI();
    },
    syncUI() {
        const ids = this.getIds();
        document.querySelectorAll('.compare-checkbox').forEach(cb => {
            cb.checked = ids.includes(Number(cb.value));
        });
        const navCount = document.getElementById('navCompareCount');
        if (navCount) {
            navCount.textContent = ids.length;
            navCount.style.display = ids.length > 0 ? 'inline-block' : 'none';
        }
        const bar = document.getElementById('compareBar');
        const barText = document.getElementById('compareBarText');
        const goBtn = document.getElementById('compareGoBtn');
        if (bar && barText && goBtn) {
            if (ids.length > 0) {
                bar.style.display = 'block';
                barText.textContent = `${ids.length} propert${ids.length === 1 ? 'y' : 'ies'} selected to compare`;
                goBtn.href = 'compare.php?ids=' + ids.join(',');
            } else {
                bar.style.display = 'none';
            }
        }
    }
};

function openLightbox(src) {
    const lb = document.getElementById('roomoraLightbox');
    const img = document.getElementById('roomoraLightboxImg');
    if (lb && img) {
        img.src = src;
        lb.classList.add('open');
    }
}

function closeLightbox() {
    const lb = document.getElementById('roomoraLightbox');
    if (lb) lb.classList.remove('open');
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

async function markReviewHelpful(reviewId, btnEl) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    try {
        const res = await fetch('api/review_helpful.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ review_id: reviewId })
        });
        const data = await res.json();
        if (data.success && btnEl) {
            btnEl.textContent = `Helpful (${data.helpful_count})`;
            btnEl.disabled = true;
            showToast('Thanks for voting!');
        }
    } catch {
        showToast('Unable to submit vote.');
    }
}
