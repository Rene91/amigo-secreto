document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.rich-description-editor').forEach(function (wrap) {
    const editor = wrap.querySelector('.rich-description-content');
    const source = wrap.querySelector('.rich-description-source');
    if (!editor || !source) return;
    wrap.classList.add('is-ready');
    wrap.querySelectorAll('[data-rich-command]').forEach(function (button) {
      button.addEventListener('mousedown', function (event) { event.preventDefault(); });
      button.addEventListener('click', function () {
        editor.focus();
        document.execCommand(button.dataset.richCommand, false, button.dataset.richValue || null);
        source.value = editor.innerHTML;
      });
    });
    editor.addEventListener('input', function () { source.value = editor.innerHTML; });
    const form = wrap.closest('form');
    if (form) form.addEventListener('submit', function () { source.value = editor.innerHTML; });
  });
  // Password eye toggle
  document.querySelectorAll('input[type="password"]').forEach(function (input) {
    if (input.dataset.toggleReady) return;
    input.dataset.toggleReady = '1';
    const wrap = document.createElement('div');
    wrap.className = 'password-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'toggle-pass';
    btn.setAttribute('aria-label', 'Mostrar contraseña');
    btn.setAttribute('title', 'Mostrar/Ocultar contraseña');
    btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    wrap.appendChild(btn);

    btn.addEventListener('click', function () {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
      btn.innerHTML = show
        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.86 21.86 0 0 1 5.06-6.94"></path><path d="M9.9 4.24A10.54 10.54 0 0 1 12 4c7 0 11 8 11 8a21.83 21.83 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>'
        : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    });
  });

  // Modal system: messages are queued; interactive modals replace the current one.
  const modalQueue = [];
  let modalOpen = false;
  const icons = { ok: '✅', error: '⛔', warn: '⚠️', info: 'ℹ️' };

  function removeModal() {
    const el = document.getElementById('appModal');
    if (el) el.remove();
  }

  function closeModal() {
    removeModal();
    modalOpen = false;
    document.body.classList.remove('modal-active');
    document.dispatchEvent(new Event('app-modal-closed'));
    if (modalQueue.length) {
      renderModal(modalQueue.shift());
    }
  }

  function renderModal(options) {
    removeModal();
    modalOpen = true;
    document.body.classList.add('modal-active');

    const opts = options || {};
    const type = ['ok', 'error', 'warn', 'info'].includes(opts.type) ? opts.type : 'info';
    const overlay = document.createElement('div');
    overlay.id = 'appModal';
    overlay.className = 'modal-overlay';
    overlay.innerHTML =
      '<div class="modal modal-' + type + (opts.size === 'lg' ? ' modal-lg' : '') + '" role="dialog" aria-modal="true" aria-labelledby="appModalTitle">' +
        '<div class="modal-head">' +
          '<span><span class="modal-icon">' + (icons[type] || '') + '</span> <span id="appModalTitle"></span></span>' +
          '<button type="button" class="modal-close" aria-label="Cerrar">&times;</button>' +
        '</div>' +
        '<div class="modal-body"></div>' +
        '<div class="modal-foot"></div>' +
      '</div>';

    overlay.querySelector('#appModalTitle').textContent = opts.title || 'Mensaje';
    const body = overlay.querySelector('.modal-body');
    if (opts.bodyText !== undefined) {
      body.className = 'modal-body modal-body-text';
      body.textContent = String(opts.bodyText);
    } else {
      body.className = 'modal-body modal-body-html';
      body.innerHTML = opts.bodyHtml || '';
    }

    const foot = overlay.querySelector('.modal-foot');
    const actions = Array.isArray(opts.actions) ? opts.actions : [];
    if (!actions.length) {
      foot.remove();
    } else {
      actions.forEach(function (action) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = action.className || 'btn btn-secondary';
        btn.textContent = action.label || 'Cerrar';
        btn.addEventListener('click', function (event) {
          if (typeof action.onClick === 'function') {
            action.onClick(event, overlay);
          }
          if (action.close !== false) {
            closeModal();
          }
        });
        foot.appendChild(btn);
      });
    }

    overlay.querySelector('.modal-close').addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) {
      // Cerrar solo con el botón cerrar (X / botones de acción).
      if (e.target === overlay) { e.preventDefault(); e.stopPropagation(); }
    });
    document.body.appendChild(overlay);

    const focusEl = overlay.querySelector('input, select, textarea, a.btn, button.modal-accept');
    if (focusEl) focusEl.focus();
  }

  window.closeModal = closeModal;
  window.showModal = function (title, message, type) {
    modalQueue.push({
      title: title,
      bodyText: message,
      type: type,
      actions: [{ label: 'Entendido', className: 'btn btn-primary' }]
    });
    if (!modalOpen) {
      renderModal(modalQueue.shift());
    }
  };
  window.showAppModal = function (options) {
    modalQueue.length = 0;
    renderModal(options || {});
  };

  document.addEventListener('click', function (e) {
    const closer = e.target && e.target.closest ? e.target.closest('[data-modal-close]') : null;
    if (closer) {
      e.preventDefault();
      closeModal();
    }
  });

  document.addEventListener('keydown', function (e) {
    // Cierre solo por botón cerrar.
    if (e.key === 'Escape' && modalOpen) { e.preventDefault(); }
  });

  document.querySelectorAll('.js-modal-message').forEach(function (el) {
    window.showModal(
      el.dataset.title || 'Mensaje',
      el.textContent.trim(),
      el.dataset.type || 'info'
    );
  });
});
