(function (global) {
  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function applyThemeAndBrand(settings) {
    if (!settings) return;
    const theme = settings.theme || 'warm';
    document.documentElement.setAttribute('data-theme', theme);
    if (settings.accentColor) {
      document.documentElement.style.setProperty('--accent', settings.accentColor);
      document.documentElement.style.setProperty('--accent-soft', hexToRgba(settings.accentColor, 0.13));
    }
    const logoEl = document.getElementById('brandLogo');
    if (logoEl && settings.logo) logoEl.src = settings.logo;

    // Partner logo (& + partnerLogo) right next to brandLogo
    if (logoEl && logoEl.parentNode) {
      let sepEl = document.getElementById('partnerSep');
      let pLogoEl = document.getElementById('partnerLogo');
      if (!sepEl) {
        sepEl = document.createElement('span');
        sepEl.id = 'partnerSep';
        sepEl.className = 'brand-partner-sep';
        sepEl.textContent = '&';
        logoEl.parentNode.insertBefore(sepEl, logoEl.nextSibling);
      }
      if (!pLogoEl) {
        pLogoEl = document.createElement('img');
        pLogoEl.id = 'partnerLogo';
        pLogoEl.className = 'brand-partner-logo';
        pLogoEl.alt = 'Partner';
        sepEl.parentNode.insertBefore(pLogoEl, sepEl.nextSibling);
      }
      const hasPartner = Boolean(settings.partnerLogo && settings.partnerLogo.trim());
      sepEl.classList.toggle('hidden', !hasPartner);
      pLogoEl.classList.toggle('hidden', !hasPartner);
      if (hasPartner) {
        pLogoEl.src = settings.partnerLogo;
        const size = Number(settings.partnerLogoSize || 40);
        const radius = settings.partnerLogoRadius != null ? Number(settings.partnerLogoRadius) : 12;
        const fit = settings.partnerLogoFit === 'contain' ? 'contain' : 'cover';
        pLogoEl.style.height = size + 'px';
        pLogoEl.style.width = fit === 'contain' ? 'auto' : size + 'px';
        pLogoEl.style.maxWidth = '160px';
        pLogoEl.style.borderRadius = radius >= 50 ? '999px' : radius + 'px';
        pLogoEl.style.objectFit = fit;
      }
    }

    const isLockup = settings.logo && settings.logo.indexOf('brand-logo.png') >= 0;
    const nameEl = document.getElementById('brandName');
    if (nameEl) {
      nameEl.textContent = I18n.loc(settings.restaurantName);
      if (nameEl.classList.contains('brand-title')) {
        nameEl.classList.toggle('hidden', isLockup);
      }
    }
    const tagEl = document.getElementById('brandTag');
    if (tagEl) {
      tagEl.textContent = I18n.loc(settings.tagline);
      tagEl.classList.toggle('hidden', isLockup);
    }
  }

  function hexToRgba(hex, alpha) {
    const clean = String(hex || '').replace('#', '');
    if (clean.length !== 6) return 'rgba(200, 90, 50, 0.12)';
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
  }

  function showToast(msg, type) {
    let wrap = document.getElementById('toastWrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'toastWrap';
      wrap.className = 'toast-wrap';
      document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + (type || '');
    el.textContent = msg;
    wrap.appendChild(el);
    setTimeout(function () {
      el.remove();
    }, 3600);
  }

  let adminGestureStep = 0; // 0->1(ru)->2(ru)->3(uz)->4(uz)->5(logo)->6(logo -> admin.html)
  let adminGestureTimer = null;
  let adminLogoBound = false;

  function resetAdminGesture() {
    adminGestureStep = 0;
    if (adminGestureTimer) {
      clearTimeout(adminGestureTimer);
      adminGestureTimer = null;
    }
  }

  function bumpAdminGestureTimer() {
    if (adminGestureTimer) clearTimeout(adminGestureTimer);
    adminGestureTimer = setTimeout(resetAdminGesture, 15000);
  }

  function advanceAdminGesture(token) {
    if (token === 'ru') {
      if (adminGestureStep === 0 || adminGestureStep === 1) {
        adminGestureStep++;
        bumpAdminGestureTimer();
      } else if (adminGestureStep === 2) {
        bumpAdminGestureTimer();
      } else {
        adminGestureStep = 1;
        bumpAdminGestureTimer();
      }
      return;
    }
    if (token === 'uz') {
      if (adminGestureStep === 2 || adminGestureStep === 3) {
        adminGestureStep++;
        bumpAdminGestureTimer();
      } else {
        resetAdminGesture();
      }
      return;
    }
    if (token === 'logo') {
      if (adminGestureStep === 4) {
        adminGestureStep = 5;
        bumpAdminGestureTimer();
      } else if (adminGestureStep === 5) {
        resetAdminGesture();
        window.location.href = 'admin.html';
      } else {
        resetAdminGesture();
      }
    }
  }

  function bindAdminLogoGesture() {
    if (adminLogoBound) return;
    const logo = document.getElementById('brandLogo');
    if (logo) {
      adminLogoBound = true;
      logo.addEventListener('click', function () {
        advanceAdminGesture('logo');
      });
    }
  }

  function renderLangSwitcher(containerId, onChange) {
    bindAdminLogoGesture();
    const el = document.getElementById(containerId);
    if (!el) return;
    const cur = I18n.getLang();
    el.innerHTML =
      '<div class="lang-switch">' +
      '<button type="button" class="lang-btn ' + (cur === 'ru' ? 'active' : '') + '" data-lang="ru">RU</button>' +
      '<button type="button" class="lang-btn ' + (cur === 'uz' ? 'active' : '') + '" data-lang="uz">UZ</button>' +
      '</div>';
    el.querySelectorAll('.lang-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const lang = btn.getAttribute('data-lang');
        advanceAdminGesture(lang);
        I18n.setLang(lang);
        renderLangSwitcher(containerId, onChange);
        if (onChange) onChange();
      });
    });
  }

  function playChime(kind) {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const notes = kind === 'ready' ? [587.33, 783.99, 1046.5] : [523.25, 659.25];
      notes.forEach(function (freq, idx) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq;
        const start = ctx.currentTime + idx * 0.12;
        gain.gain.setValueAtTime(0.001, start);
        gain.gain.exponentialRampToValueAtTime(0.16, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, start + 0.35);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(start);
        osc.stop(start + 0.36);
      });
    } catch (_) {}
  }

  function formatTime(ts) {
    if (!ts) return '';
    return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function statusBadge(status) {
    if (status === 'new') return '<span class="pill pill-info">' + escapeHtml(I18n.t('statusNew')) + '</span>';
    if (status === 'kitchen') return '<span class="pill pill-warning">' + escapeHtml(I18n.t('statusKitchen')) + '</span>';
    if (status === 'ready') return '<span class="pill pill-success">' + escapeHtml(I18n.t('statusReady')) + '</span>';
    return '<span class="pill">' + escapeHtml(I18n.t('statusCompleted')) + '</span>';
  }

  global.UI = {
    escapeHtml,
    applyThemeAndBrand,
    showToast,
    renderLangSwitcher,
    playChime,
    formatTime,
    statusBadge
  };
})(window);
