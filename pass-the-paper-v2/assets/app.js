(function () {
  'use strict';

  function startCountdown(seconds, textarea, onEnd) {
    var el = document.querySelector('[data-timer]');
    if (!el || !seconds) return;
    var left = Number(seconds);
    el.textContent = left;
    var id = setInterval(function () {
      left -= 1;
      var shown = Math.max(0, left);
      el.textContent = shown;
      el.classList.toggle('timer-low', shown <= 5);
      if (left <= 0) {
        clearInterval(id);
        onEnd && onEnd();
      }
    }, 1000);
  }

  function setupPlayForm() {
    var form = document.querySelector('[data-play-form]');
    if (!form) return;

    var seconds = Number(form.dataset.seconds || 15);
    var allowSkip = form.dataset.allowSkip === '1';
    var targetId = form.dataset.targetId || '';
    var textarea = form.querySelector('#comment_text');
    var submitBtn = form.querySelector('[data-submit-btn]');
    var skipBtn = form.querySelector('[data-skip-btn]');
    var skipField = form.querySelector('input[name="skip"]');
    var charCount = document.querySelector('[data-char-count]');
    var draftKey = 'ptp_draft_' + targetId;

    // Restore an unsent draft (covers reloads / dropped connections).
    if (textarea) {
      try {
        var saved = localStorage.getItem(draftKey);
        if (saved) textarea.value = saved;
      } catch (e) { /* localStorage unavailable, ignore */ }

      var updateCount = function () {
        if (charCount) charCount.textContent = String(textarea.value.length);
      };
      updateCount();
      textarea.addEventListener('input', function () {
        updateCount();
        try { localStorage.setItem(draftKey, textarea.value); } catch (e) {}
      });
    }

    var submitting = false;
    form.addEventListener('submit', function () {
      if (submitting) return;
      submitting = true;
      if (submitBtn) submitBtn.disabled = true;
      if (skipBtn) skipBtn.disabled = true;
      try { localStorage.removeItem(draftKey); } catch (e) {}
    });

    if (skipBtn) {
      skipBtn.addEventListener('click', function () {
        if (skipField) skipField.value = '1';
      });
    }

    startCountdown(seconds, textarea, function () {
      var hasText = textarea && textarea.value.trim() !== '';
      if (hasText) {
        // They wrote something — send it rather than throwing it away.
        form.requestSubmit ? form.requestSubmit(submitBtn) : form.submit();
      } else if (allowSkip) {
        if (skipField) skipField.value = '1';
        form.requestSubmit ? form.requestSubmit() : form.submit();
      } else {
        var note = document.querySelector('[data-time-note]');
        if (note) note.textContent = 'Time is up — add a quick kind word to continue.';
      }
    });

    var offlineNote = document.querySelector('[data-offline-note]');
    if (offlineNote) {
      var updateOnline = function () { offlineNote.hidden = navigator.onLine; };
      window.addEventListener('online', updateOnline);
      window.addEventListener('offline', updateOnline);
      updateOnline();
    }
  }

  function setupRevealKeyboardNav() {
    var nav = document.querySelector('[data-reveal-nav]');
    if (!nav) return;
    document.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight' || e.key === ' ') {
        window.location = nav.dataset.next;
      } else if (e.key === 'ArrowLeft') {
        window.location = nav.dataset.prev;
      }
    });
  }

  function setupPrintButton() {
    var btn = document.querySelector('[data-print-btn]');
    if (!btn) return;
    btn.addEventListener('click', function () { window.print(); });
  }

  function setupResetGuard() {
    var form = document.querySelector('[data-reset-form]');
    if (!form) return;
    var input = form.querySelector('[data-reset-confirm]');
    var buttons = form.querySelectorAll('[data-reset-btn]');
    if (!input) return;
    input.addEventListener('input', function () {
      var ok = input.value.trim().toUpperCase() === 'RESET';
      buttons.forEach(function (b) { b.disabled = !ok; });
    });
    form.addEventListener('submit', function (e) {
      var submitter = e.submitter;
      var label = submitter ? submitter.textContent.trim() : 'this action';
      if (!window.confirm('Are you sure? "' + label + '" cannot be undone.')) {
        e.preventDefault();
      }
    });
  }

  function setupAdminLiveRefresh() {
    var grid = document.querySelector('[data-stats-grid]');
    var body = document.querySelector('[data-progress-body]');
    if (!grid && !body) return;
    var note = document.querySelector('[data-refresh-note]');
    var bar = document.querySelector('[data-live-bar]');
    var pinEl = document.querySelector('[data-live-pin]');

    var statusLabel = { done: 'Done', in_progress: 'In progress', not_started: 'Not started' };

    function render(data) {
      var stats = data.stats;
      document.querySelectorAll('[data-stat]').forEach(function (el) {
        var key = el.dataset.stat;
        el.textContent = key === 'percent' ? stats.percent + '%' : stats[key];
      });
      if (bar) bar.style.width = stats.percent + '%';
      if (pinEl) pinEl.textContent = data.pin;
      if (body) {
        body.innerHTML = data.rows.map(function (r) {
          return '<tr><td>' + escapeHtml(r.name) + '</td><td>' + r.done + '</td><td>' + r.total +
            '</td><td><span class="pill pill-' + r.status + '">' + statusLabel[r.status] + '</span></td></tr>';
        }).join('');
      }
    }

    function escapeHtml(s) {
      var d = document.createElement('div');
      d.textContent = s;
      return d.innerHTML;
    }

    function poll() {
      fetch('status.php', { headers: { 'Accept': 'application/json' } })
        .then(function (res) { if (!res.ok) throw new Error('bad response'); return res.json(); })
        .then(function (data) {
          render(data);
          if (note) note.textContent = 'live';
        })
        .catch(function () {
          if (note) note.textContent = 'refresh paused — check connection';
        });
    }

    poll();
    setInterval(poll, 6000);
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupPlayForm();
    setupRevealKeyboardNav();
    setupPrintButton();
    setupResetGuard();
    setupAdminLiveRefresh();
  });
})();
