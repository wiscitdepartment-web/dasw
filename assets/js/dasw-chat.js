(function () {
  'use strict';

  var root = document.getElementById('dasw-chat-root');
  if (!root) return;

  var cfgEl = document.getElementById('dasw-chat-config');
  var cfg = { apiUrl: 'chat_api.php', csrf: '', available: true, mascotUrl: '' };
  if (cfgEl) {
    try {
      cfg = Object.assign(cfg, JSON.parse(cfgEl.textContent || '{}'));
    } catch (e) { /* keep defaults */ }
  }

  var launcher = root.querySelector('.dasw-chat__launcher');
  var panel = root.querySelector('.dasw-chat__panel');
  var closeBtn = root.querySelector('.dasw-chat__close');
  var form = root.querySelector('.dasw-chat__form');
  var input = root.querySelector('.dasw-chat__input');
  var messages = root.querySelector('.dasw-chat__messages');
  var sendBtn = root.querySelector('.dasw-chat__send');
  var open = false;
  var busy = false;
  var greeted = false;

  root.hidden = false;
  root.removeAttribute('hidden');

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function setThinking(on) {
    root.classList.toggle('is-thinking', !!on);
  }

  function addBubble(role, text, opts) {
    opts = opts || {};
    var div = document.createElement('div');
    div.className = 'dasw-chat__msg dasw-chat__msg--' + role + (opts.thinking ? ' dasw-chat__msg--thinking' : '');
    if (role === 'bot' && cfg.mascotUrl) {
      var avatar = document.createElement('img');
      avatar.className = 'dasw-chat__mascot dasw-chat__mascot--bubble';
      avatar.src = cfg.mascotUrl;
      avatar.alt = '';
      avatar.width = 28;
      avatar.height = 28;
      avatar.decoding = 'async';
      div.appendChild(avatar);
    }
    var bubble = document.createElement('div');
    bubble.className = 'dasw-chat__bubble dasw-chat__bubble--' + role;
    bubble.innerHTML = '<p>' + escapeHtml(text).replace(/\n/g, '<br>') + '</p>';
    div.appendChild(bubble);
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
    return div;
  }

  function setOpen(next) {
    open = !!next;
    if (panel) panel.hidden = !open;
    if (launcher) launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    root.classList.toggle('is-open', open);
    if (!open) setThinking(false);
    if (open && !greeted) {
      greeted = true;
      if (!cfg.available) {
        addBubble('bot', 'Chat unavailable right now. Please use the Contact page or call the Bacolod office.');
      } else {
        addBubble('bot', 'Hi — I’m Warlen, your site guide. Ask me anything from our company profile.');
      }
      if (input && cfg.available) input.focus();
    }
  }

  if (launcher) {
    launcher.addEventListener('click', function () {
      setOpen(!open);
    });
  }
  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      setOpen(false);
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && open) setOpen(false);
  });

  if (!form || !input) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;

    var text = (input.value || '').trim();
    if (!text) return;
    if (text.length > 500) {
      addBubble('bot', 'Please keep questions under 500 characters.');
      return;
    }

    if (!cfg.available) {
      addBubble('bot', 'Chat unavailable. The assistant is not configured yet.');
      return;
    }

    addBubble('user', text);
    input.value = '';
    busy = true;
    setThinking(true);
    if (sendBtn) sendBtn.disabled = true;
    var thinking = addBubble('bot', 'Thinking…', { thinking: true });

    fetch(cfg.apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ message: text, csrf_token: cfg.csrf || '' }),
    })
      .then(function (res) {
        return res.text().then(function (raw) {
          var data = null;
          var trimmed = (raw || '').replace(/^\uFEFF/, '').trim();
          if (trimmed) {
            try {
              data = JSON.parse(trimmed);
            } catch (err) {
              data = null;
            }
          }
          if (!data || typeof data !== 'object') {
            var hint = res.status === 419
              ? 'Session expired. Refresh the page and try again.'
              : (res.status ? ('Server error (' + res.status + '). Try again in a moment.') : 'Unexpected response.');
            data = { ok: false, error: hint };
          }
          return { status: res.status, data: data };
        });
      })
      .then(function (result) {
        if (thinking && thinking.parentNode) thinking.parentNode.removeChild(thinking);
        if (result.data && result.data.ok && result.data.reply) {
          addBubble('bot', result.data.reply);
        } else {
          addBubble('bot', (result.data && result.data.error) || 'Sorry, I could not answer that right now.');
        }
      })
      .catch(function () {
        if (thinking && thinking.parentNode) thinking.parentNode.removeChild(thinking);
        addBubble('bot', 'Network error. Please try again.');
      })
      .finally(function () {
        busy = false;
        setThinking(false);
        if (sendBtn) sendBtn.disabled = false;
        input.focus();
      });
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    }
  });
})();
