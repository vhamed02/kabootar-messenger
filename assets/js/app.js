/* ============================================================
   Kabootar — SPA Client
   ============================================================ */
'use strict';

// ── Emoji data ────────────────────────────────────────────────
const EMOJIS = {
  'Smileys': ['😀','😃','😄','😁','😆','😅','🤣','😂','🙂','😊','😇','🥰','😍','🤩','😘','😗','😚','😙','🥲','😋','😛','😜','🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐','😐','😑','😶','😏','😒','🙄','😬','😮','🤯','😯','😦','😧','😮‍💨','😲','🥱','😴','🤤','😪','😵','🤧','🤒','🤕','😷','🤮','🤢','🥴','😵‍💫','😡','😠','🤬','😤','😈','👿'],
  'People':  ['👋','🤚','🖐️','✋','🤙','👌','🤌','✌️','🤞','🖕','☝️','👍','👎','✊','👊','🤛','🤜','🤝','🙌','👏','🤲','🙏','💪','👀','👁️','👣','🫂','💅','🫀','🫁','🧠','🦷','🦴','👋🏽','🫶','❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❤️‍🔥','💕','💞','💓','💗','💖','💘','💝','💟'],
  'Animals': ['🐶','🐱','🐭','🐹','🐰','🦊','🐻','🐼','🐨','🐯','🦁','🐮','🐷','🐸','🐵','🙈','🙉','🙊','🐔','🐧','🐦','🦆','🦅','🦉','🦇','🐺','🐗','🐴','🦄','🐝','🪱','🦋','🐛','🐌','🐞','🐜','🦟','🦗','🕷️','🦂','🐢','🐍','🦎','🦖','🦕','🐙','🦑','🦞','🦀','🐡','🐠','🐟','🐬','🐳','🐋','🦈','🐊'],
  'Food':    ['🍎','🍊','🍋','🍇','🍓','🍒','🍑','🥭','🍍','🥥','🥝','🍅','🥑','🍆','🥦','🥬','🌽','🌶️','🫑','🥕','🧅','🧄','🥔','🍠','🥐','🥖','🫓','🧀','🥚','🍳','🧈','🥞','🧇','🥓','🥩','🍗','🍖','🌭','🍔','🍟','🍕','🌮','🌯','🫔','🥗','🍜','🍝','🍛','🍲','🍱','🍣','🍤','🦪','🍦','🎂','🍰','🍫','☕','🍺','🥂'],
  'Travel':  ['🚗','🚕','🚙','🏎️','🚓','🚑','🚒','🚐','🛻','🚚','🚂','🚃','🚄','✈️','🛩️','🚀','🛸','🚁','⛵','🚢','🛳️','⛽','🏠','🏡','🏢','🏣','🏤','🏥','🏦','🏨','🏩','🏫','🏭','🏰','🏯','🗼','⛩️','🗽','🗿','🌋','⛰️','🏔️','🌁','🌃','🌄','🌅','🌆','🌇','🌉','🎠','🎡','🎢','🗺️','🧭'],
  'Objects': ['⌚','📱','📲','💻','⌨️','🖥️','🖨️','🖱️','🖲️','💾','💿','📀','📷','📸','📹','🎥','📞','☎️','📟','📠','📺','📻','🎙️','🎚️','🎛️','⏱️','⏰','🔋','🔌','💡','🔦','🕯️','🪔','🧯','🛢️','💸','💵','💳','💎','⚖️','🔧','🔨','⚒️','🛠️','🔩','🧲','🪜','🧪','🔬','🔭','📡','💊','🩺','🩻','🪬','🔑','🗝️','🔐','🔒','🔓'],
  'Symbols': ['❤️','✅','❌','⭕','🔴','🟠','🟡','🟢','🔵','🟣','🟤','⚫','⚪','🔺','🔻','💯','✔️','❎','🔔','🔕','📢','📣','💬','💭','💤','🚫','⛔','🛑','⚠️','🚧','♻️','✨','🎊','🎉','🎈','🎁','🎀','🎗️','🏆','🥇','🥈','🥉','⚽','🏀','🏈','⚾','🎾','🏐','🎮','🎯','🎲','🃏','🀄','🎴','🔮','🪄'],
};

// ── Helpers ───────────────────────────────────────────────────
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

function esc(str) {
  return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatTime(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  const now = new Date();
  const diff = Math.floor((now - d) / 86400000);
  if (diff === 0) return 'Today';
  if (diff === 1) return 'Yesterday';
  return d.toLocaleDateString([], {month:'short', day:'numeric', year: diff > 365 ? 'numeric' : undefined});
}

function formatSize(bytes) {
  if (!bytes) return '';
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1048576) return (bytes/1024).toFixed(1) + ' KB';
  return (bytes/1048576).toFixed(1) + ' MB';
}

function initials(name) {
  return (name || '?').split(' ').slice(0,2).map(w => w[0]).join('').toUpperCase();
}

// Color from name (consistent)
function avatarColor(name) {
  const colors = ['#2AABEE','#E8635A','#4CAF7D','#E67E22','#9B59B6','#1ABC9C','#E91E63','#3F51B5'];
  let hash = 0;
  for (const c of String(name||'')) hash = (hash << 5) - hash + c.charCodeAt(0);
  return colors[Math.abs(hash) % colors.length];
}

function makeAvatar(name, imgSrc, size = 38) {
  const color = avatarColor(name);
  if (imgSrc) {
    return `<div class="avatar" style="width:${size}px;height:${size}px;background:${color}">
              <img src="${esc(imgSrc)}" alt="" loading="lazy">
            </div>`;
  }
  return `<div class="avatar" style="width:${size}px;height:${size}px;background:${color};font-size:${Math.floor(size*0.38)}px">
            ${esc(initials(name))}
          </div>`;
}

// ── Resolve base path (set by PHP in window.KABOOTAR.base) ──
// Works whether app lives at domain root OR in a subdirectory.
const _base = (window.KABOOTAR?.base ?? '').replace(/\/+$/, '');

// ── API wrapper ──────────────────────────────────────────────
const API = {
  base: _base + '/api.php',
  token: null,

  async call(action, data = {}) {
    // Send token both in header AND query param (cPanel often strips Authorization header)
    const url = this.token
      ? this.base + '?token=' + encodeURIComponent(this.token)
      : this.base;
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        ...(this.token ? {'Authorization': `Bearer ${this.token}`} : {}),
      },
      body: JSON.stringify({action, ...data}),
    });
    const json = await res.json();
    // Global 401 handler: if token is rejected, force re-login
    if (res.status === 401 && action !== 'login' && action !== 'register') {
      if (window.app && typeof window.app.forceLogout === 'function') {
        window.app.forceLogout();
      }
    }
    return json;
  },

  async upload(file, onProgress) {
    return new Promise((resolve, reject) => {
      const fd = new FormData();
      fd.append('file', file);
      const xhr = new XMLHttpRequest();
      // Send token in both header and query param (cPanel compatibility)
      xhr.open('POST', _base + '/upload.php?token=' + encodeURIComponent(this.token));
      xhr.setRequestHeader('Authorization', `Bearer ${this.token}`);
      xhr.upload.onprogress = e => {
        if (e.lengthComputable && onProgress) onProgress(e.loaded / e.total);
      };
      xhr.onload = () => {
        try { resolve(JSON.parse(xhr.responseText)); }
        catch { reject(new Error('Upload failed')); }
      };
      xhr.onerror = () => reject(new Error('Network error'));
      xhr.send(fd);
    });
  },
};

// ── Main App ──────────────────────────────────────────────────
class Kabootar {
  constructor() {
    this.ws          = null;
    this.wsReady     = false;
    this.usePolling  = false;  // Fallback to polling if WS fails
    this.pollingTimer = null;
    this.lastMsgId   = 0;
    this.loadingOlder = false; // Prevent scroll loop
    this.me          = null;
    this.contacts    = [];
    this.activeUser  = null;   // {id, name, phone, avatar}
    this.messages    = {};     // userId => []
    this.unread      = {};     // userId => count
    this.typingTimer = {};
    this.msgPage     = {};
    this.clientMsgId = Date.now();
    this.replyTo     = null;    // { id, sender_name, content, msg_type, file_name }
    this._uiBound    = false;
    this.reconnectDelay = 1000;
    this.maxReconnect   = 30000;
    this.wsConnecting   = false;
    this.wsFailCount    = 0;
    this._pingInterval  = null;
    this._emojiOpen     = false;
    this.messageObserver = null; // Intersection Observer for read receipts
    this.unreadMessages  = new Set(); // Track unread message IDs
    
    // Register service worker for PWA
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register(_base + '/sw.js').catch(() => {});
    }
  }

  // ── Init ──────────────────────────────────────────────────
  init() {
    this._setupMobileViewport();   // keyboard + safe-area handling

    API.token = localStorage.getItem('sc_token');
    if (!API.token) {
      this.showAuth();
      return;
    }
    this.me = JSON.parse(localStorage.getItem('sc_user') || 'null');

    // Validate token with server before showing the app
    this.validateAndStart();
  }

  async validateAndStart() {
    try {
      const r = await API.call('me');
      if (!r.ok) {
        // Token is invalid or expired — force login
        this.forceLogout();
        return;
      }
      // Update user data from server
      this.me = r.user;
      localStorage.setItem('sc_user', JSON.stringify(this.me));
    } catch (e) {
      // Network error — use cached data, but still show the app
      console.warn('[INIT] Network error during validation, using cached data:', e);
      if (!this.me) {
        this.forceLogout();
        return;
      }
    }

    this.showApp();
    this.loadContacts();
    this._startTransport();
    this.bindUI();
  }

  // Decide transport based on server config
  _startTransport() {
    const transport = window.KABOOTAR?.transport || 'polling';
    if (transport === 'websocket') {
      this.connectWS();
    } else {
      // Polling mode — skip WebSocket entirely
      this.usePolling = true;
      document.body.classList.add('polling-mode');
      this.startPolling();
    }
  }

  // Force logout without calling server (token already invalid)
  forceLogout() {
    localStorage.removeItem('sc_token');
    localStorage.removeItem('sc_user');
    API.token = null;
    this.me = null;
    if (this.ws) { this.ws.close(); this.ws = null; }
    this.stopPolling();
    clearInterval(this._pingInterval);
    this.showAuth();
    $('#app').classList.add('hidden');
    $('#auth-screen').classList.remove('hidden');
  }

  // ── iOS / Mobile viewport + keyboard handler ──────────────
  // Uses the visualViewport API (supported on all modern iOS/Android).
  // When the on-screen keyboard slides up it reduces visualViewport.height
  // but NOT window.innerHeight.  We compute the difference and write it
  // into --keyboard-h so CSS can push the chat-area bottom up.
  _setupMobileViewport() {
    const root = document.documentElement;

    if (!window.visualViewport) {
      // Fallback: try the window resize event (works on Android)
      let lastWinH = window.innerHeight;
      window.addEventListener('resize', () => {
        const diff = lastWinH - window.innerHeight;
        root.style.setProperty('--keyboard-h', Math.max(0, diff) + 'px');
        lastWinH = window.innerHeight;
      }, { passive: true });
      return;
    }

    const vv = window.visualViewport;

    const update = () => {
      // Keyboard height = gap between visual viewport bottom and window bottom
      const kbH = Math.max(
        0,
        window.innerHeight - Math.round(vv.height + vv.offsetTop)
      );
      root.style.setProperty('--keyboard-h', kbH + 'px');

      // When keyboard appears, scroll messages to the bottom so the most
      // recent message is still visible above the keyboard.
      if (kbH > 80 && this.activeUser) {
        // Small delay lets the CSS transition finish first
        setTimeout(() => this.scrollToBottom?.(), 80);
      }
    };

    vv.addEventListener('resize', update, { passive: true });
    vv.addEventListener('scroll', update, { passive: true });

    // Also re-run on orientation change
    window.addEventListener('orientationchange', () => {
      setTimeout(update, 300);
    }, { passive: true });
  }

  // ── Auth ──────────────────────────────────────────────────
  showAuth() {
    $('#auth-screen').classList.remove('hidden');
    $('#app').classList.add('hidden');

    $('#show-register').onclick = () => {
      $('#login-form').classList.add('hidden');
      $('#register-form').classList.remove('hidden');
    };
    $('#show-login').onclick = () => {
      $('#register-form').classList.add('hidden');
      $('#login-form').classList.remove('hidden');
    };

    $('#btn-login').onclick    = () => this.doLogin();
    $('#btn-register').onclick = () => this.doRegister();

    ['login-phone','login-password'].forEach(id =>
      $('#' + id).addEventListener('keydown', e => e.key === 'Enter' && this.doLogin())
    );
    ['reg-name','reg-phone','reg-password'].forEach(id =>
      $('#' + id).addEventListener('keydown', e => e.key === 'Enter' && this.doRegister())
    );
  }

  async doLogin() {
    const phone    = $('#login-phone').value.trim();
    const password = $('#login-password').value;
    const errEl    = $('#login-error');

    errEl.classList.add('hidden');
    if (!phone || !password) { errEl.textContent = 'Enter phone and password'; errEl.classList.remove('hidden'); return; }

    $('#btn-login').disabled = true;
    $('#btn-login').textContent = 'Signing in…';

    const r = await API.call('login', {phone, password});

    $('#btn-login').disabled = false;
    $('#btn-login').textContent = 'Sign In';

    if (!r.ok) { errEl.textContent = r.error; errEl.classList.remove('hidden'); return; }

    API.token = r.token;
    localStorage.setItem('sc_token', r.token);
    localStorage.setItem('sc_user',  JSON.stringify(r.user));
    this.me = r.user;
    this.showApp();
    this.loadContacts();
    this._startTransport();
    this.bindUI();
  }

  async doRegister() {
    const name     = $('#reg-name').value.trim();
    const phone    = $('#reg-phone').value.trim();
    const password = $('#reg-password').value;
    const errEl    = $('#reg-error');

    errEl.classList.add('hidden');
    if (!name || !phone || !password) { errEl.textContent = 'All fields are required'; errEl.classList.remove('hidden'); return; }

    $('#btn-register').disabled = true;
    $('#btn-register').textContent = 'Creating…';

    const r = await API.call('register', {name, phone, password});

    $('#btn-register').disabled = false;
    $('#btn-register').textContent = 'Create Account';

    if (!r.ok) { errEl.textContent = r.error; errEl.classList.remove('hidden'); return; }

    API.token = r.token;
    localStorage.setItem('sc_token', r.token);
    localStorage.setItem('sc_user',  JSON.stringify(r.user));
    this.me = r.user;
    this.showApp();
    this.loadContacts();
    this._startTransport();
    this.bindUI();
  }

  logout() {
    API.call('logout').catch(() => {});
    this.stopPolling();
    localStorage.removeItem('sc_token');
    localStorage.removeItem('sc_user');
    API.token = null;
    this.me = null;
    if (this.ws) { this.ws.close(); this.ws = null; }
    clearInterval(this._pingInterval);
    this.showAuth();
    $('#app').classList.add('hidden');
    $('#auth-screen').classList.remove('hidden');
  }

  // ── Show app ──────────────────────────────────────────────
  showApp() {
    $('#auth-screen').classList.add('hidden');
    $('#app').classList.remove('hidden');
    if (this.me) this.renderMyAvatar();
    
    // Request notification permission
    this.requestNotificationPermission();
  }

  renderMyAvatar() {
    $('#sidebar-avatar').innerHTML = makeAvatar(this.me.name, this.me.avatar);
    const big = $('#profile-avatar-big');
    if (big) big.innerHTML = makeAvatar(this.me.name, this.me.avatar, 72);
  }

  // ── Bind static UI ────────────────────────────────────────
  bindUI() {
    if (this._uiBound) return;   // prevent double-binding
    this._uiBound = true;
    // Add contact
    $('#btn-add-contact').onclick = () => this.openModal('modal-add-contact');

    // Confirm add
    $('#btn-confirm-add-contact').onclick = () => this.doAddContact();
    ['add-phone','add-name'].forEach(id =>
      $('#' + id).addEventListener('keydown', e => e.key === 'Enter' && this.doAddContact())
    );

    // Profile
    $('#my-avatar-btn').onclick = () => this.openProfileModal();
    $('#btn-save-profile').onclick = () => this.doSaveProfile();
    $('#btn-logout').onclick = () => this.logout();

    // Menu
    $('#btn-menu').onclick = (e) => {
      e.stopPropagation();
      const m = $('#app-menu');
      const rect = e.currentTarget.getBoundingClientRect();
      m.style.top  = rect.bottom + 4 + 'px';
      m.style.right = (window.innerWidth - rect.right) + 'px';
      m.classList.toggle('hidden');
    };
    $('#menu-profile').onclick    = () => { $('#app-menu').classList.add('hidden'); this.openProfileModal(); };
    $('#menu-add-contact').onclick = () => { $('#app-menu').classList.add('hidden'); this.openModal('modal-add-contact'); };
    $('#menu-logout').onclick      = () => this.logout();

    // Modal close buttons
    $$('.modal-close').forEach(btn => {
      btn.onclick = () => this.closeModal(btn.dataset.modal);
    });

    $$('.modal-overlay').forEach(ov => {
      ov.onclick = (e) => { if (e.target === ov) this.closeModal(ov.id); };
    });

    // Back button (mobile)
    $('#btn-back').onclick = () => this.closeChatMobile();

    // Composer
    const input = $('#composer-input');
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); this.sendTextMessage(); }
    });
    input.addEventListener('input', () => this.onTyping());
    
    // Fix keyboard on mobile - scroll when focused
    input.addEventListener('focus', () => {
      setTimeout(() => {
        this.scrollToBottom(false);
        window.scrollTo(0, document.body.scrollHeight);
      }, 300);
    });

    $('#btn-send').onclick   = () => this.sendTextMessage();
    $('#btn-attach').onclick = () => $('#file-input').click();
    $('#file-input').onchange = (e) => { if (e.target.files[0]) this.uploadAndSend(e.target.files[0]); };

    // Emoji
    $('#btn-emoji').onclick = (e) => { e.stopPropagation(); this.toggleEmojiPicker(); };
    this.buildEmojiPicker();

    // Drag & drop on chat area
    const ca = $('#chat-area');
    ca.addEventListener('dragover', (e) => { e.preventDefault(); this.showDropOverlay(); });
    ca.addEventListener('dragleave', () => this.hideDropOverlay());
    ca.addEventListener('drop', (e) => {
      e.preventDefault();
      this.hideDropOverlay();
      const f = e.dataTransfer.files[0];
      if (f) this.uploadAndSend(f);
    });

    // Close dropdowns on click
    document.addEventListener('click', () => {
      $('#app-menu').classList.add('hidden');
      if (this._emojiOpen) { this.closeEmojiPicker(); }
    });

    // Contact search
    $('#contact-search').addEventListener('input', (e) => this.filterContacts(e.target.value));

    // Lightbox close
    const closeLightbox = () => this.closeLightbox();
    $('#lightbox').addEventListener('click', (e) => {
      if (e.target === $('#lightbox')) closeLightbox();
    });
    $('#lightbox-close-btn').onclick = closeLightbox;

    // Single click handler for messages-list (reply btn, quote jump, lightbox)
    $('#messages-list').addEventListener('click', (e) => {
      // 1. Reply button
      const btn = e.target.closest('.msg-reply-btn');
      if (btn) {
        e.preventDefault();
        e.stopPropagation();
        const row = btn.closest('.msg-row');
        if (row) this._triggerReplyFromRow(row, row.dataset.msgId);
        return;
      }
      // 2. Reply quote → scroll to original message and flash it
      const quote = e.target.closest('.reply-quote');
      if (quote) {
        const targetId = quote.dataset.replyTarget;
        const el = document.getElementById(targetId);
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'center' });
          el.classList.add('msg-highlight');
          setTimeout(() => el.classList.remove('msg-highlight'), 1200);
        }
        return;
      }
      // 3. Image lightbox
      const img = e.target.closest('.msg-image');
      if (img) { this.openLightbox(img.dataset.full || img.src, 'image'); return; }
      // 4. Video lightbox
      const vid = e.target.closest('.msg-video');
      if (vid) { this.openLightbox(vid.dataset.src, 'video'); }
    });

    // Reply bar close
    const replyBarClose = $('#reply-bar-close');
    if (replyBarClose) replyBarClose.onclick = () => this.clearReply();

    // Reply: swipe right on mobile OR right-click on desktop
    this._bindReplyGestures();

    // Video duration — load metadata when video element is in DOM
    $('#messages-list').addEventListener('loadedmetadata', (e) => {
      if (e.target.classList.contains('msg-video-thumb')) {
        const wrap = e.target.closest('.msg-video');
        if (!wrap) return;
        const durEl = wrap.querySelector('.msg-video-dur');
        if (durEl) durEl.textContent = formatDuration(e.target.duration);
      }
    }, true); // capture phase so we catch events from dynamic elements

    // Message list scroll → load older messages
    $('#messages-wrap').addEventListener('scroll', () => {
      const wrap = $('#messages-wrap');
      // Only load when scrolled to TOP (not bottom)
      if (wrap.scrollTop < 60 && this.activeUser && !this.loadingOlder) {
        this.loadOlderMessages();
      }
    });
  }

  // ── Reply gestures ────────────────────────────────────────
  _bindReplyGestures() {
    const list = $('#messages-list');

    // Mobile: swipe right gesture
    let touchStartX = 0;
    let touchStartY = 0;
    let swipeRow    = null;
    let swipeDone   = false;

    list.addEventListener('touchstart', (e) => {
      // Don't trigger swipe if touching the reply button itself
      if (e.target.closest('.msg-reply-btn')) return;
      const row = e.target.closest('.msg-row');
      if (!row) return;
      touchStartX = e.touches[0].clientX;
      touchStartY = e.touches[0].clientY;
      swipeRow    = row;
      swipeDone   = false;
    }, { passive: true });

    list.addEventListener('touchmove', (e) => {
      if (!swipeRow || swipeDone) return;
      const dx = e.touches[0].clientX - touchStartX;
      const dy = Math.abs(e.touches[0].clientY - touchStartY);
      if (dx > 0 && dy < 30) {
        const progress = Math.min(dx / 80, 1);
        swipeRow.style.transform = `translateX(${progress * 55}px)`;
        swipeRow.style.transition = 'none';
        if (dx > 80 && !swipeDone) {
          swipeDone = true;
          this._triggerReplyFromRow(swipeRow, swipeRow.dataset.msgId);
        }
      }
    }, { passive: true });

    list.addEventListener('touchend', () => {
      if (swipeRow) {
        swipeRow.style.transition = 'transform .2s ease';
        swipeRow.style.transform  = '';
        swipeRow = null;
      }
    }, { passive: true });
  }

  _triggerReplyFromRow(row, msgId) {
    // Try this.messages first
    let msg = null;
    if (this.activeUser) {
      const arr = this.messages[this.activeUser.id] || [];
      msg = arr.find(m => String(m.id) === String(msgId));
    }
    // Fallback: read data directly from the DOM bubble
    if (!msg) {
      const bubble = row.querySelector('.msg-bubble');
      const isSentRow = row.classList.contains('sent');
      const timeEl = row.querySelector('.msg-time');
      // Try to get text content from the bubble (skip reply-quote and msg-meta)
      let content = '';
      let msgType = 'text';
      if (row.querySelector('.msg-image'))      msgType = 'image';
      else if (row.querySelector('.msg-video')) msgType = 'video';
      else if (row.querySelector('.msg-file'))  msgType = 'file';
      else {
        const textEl = bubble?.querySelector('div:not(.msg-meta):not(.reply-quote)');
        content = textEl?.textContent?.trim() || '';
      }
      const fileName = row.querySelector('.msg-file-name')?.textContent || '';
      msg = {
        id:          msgId,
        sender_id:   isSentRow ? this.me?.id : this.activeUser?.id,
        msg_type:    msgType,
        content:     content,
        file_name:   fileName,
      };
    }

    const isSent     = row.classList.contains('sent');
    const senderName = isSent ? 'You' : (this.activeUser?.name || 'Unknown');

    this.setReply({
      id:          msg.id,
      sender_name: senderName,
      content:     msg.content,
      msg_type:    msg.msg_type,
      file_name:   msg.file_name,
    });

    // Animate the row briefly
    row.classList.add('reply-bounce');
    setTimeout(() => row.classList.remove('reply-bounce'), 400);

    $('#composer-input')?.focus();
  }

  setReply(msg) {
    this.replyTo = msg;

    const bar    = document.getElementById('reply-bar');
    const nameEl = document.getElementById('reply-bar-name');
    const textEl = document.getElementById('reply-bar-text');

    if (!bar || !nameEl || !textEl) {
      console.error('[REPLY] elements missing', {bar, nameEl, textEl});
      return;
    }

    nameEl.textContent = msg.sender_name || '';

    let preview = (msg.content || '').substring(0, 80);
    if (msg.msg_type === 'image')       preview = '📷 Photo';
    else if (msg.msg_type === 'video')  preview = '🎥 Video';
    else if (msg.msg_type === 'file')   preview = '📎 ' + (msg.file_name || 'File');
    textEl.textContent = preview;

    bar.classList.remove('hidden');
  }

  clearReply() {
    this.replyTo = null;
    $('#reply-bar')?.classList.add('hidden');
  }

  // ── WebSocket ─────────────────────────────────────────────
  connectWS() {
    if (this.wsConnecting) return;
    if (this.ws && this.ws.readyState <= 1) return;
    this.wsConnecting = true;

    const url = window.KABOOTAR.wsUrl;

    try {
      this.ws = new WebSocket(url);
    } catch (e) {
      console.error('[WS] Failed:', e);
      this.wsConnecting = false;
      this.wsFailCount++;
      this.checkFallbackToPolling();
      return;
    }

    this.ws.onopen = () => {
      this.wsConnecting  = false;
      this.wsReady       = true;
      this.wsFailCount   = 0;
      this.reconnectDelay = 1000;
      // Authenticate
      this.wsSend({type: 'auth', token: API.token});
    };

    this.ws.onmessage = (e) => {
      try { this.onWSMessage(JSON.parse(e.data)); }
      catch (err) { console.error('[WS] Parse error:', err); }
    };

    this.ws.onerror = (e) => {
      console.warn('[WS] Error:', e);
      this.wsReady    = false;
      this.wsConnecting = false;
      this.wsFailCount++;
    };

    this.ws.onclose = (e) => {
      console.warn('[WS] Closed:', e.code, e.reason);
      this.wsReady    = false;
      this.wsConnecting = false;
      this.wsFailCount++;
      this.checkFallbackToPolling();
    };
  }

  checkFallbackToPolling() {
    // After 3 failed WebSocket attempts, switch to polling
    if (this.wsFailCount >= 3 && !this.usePolling) {
      console.warn('[POLLING] WebSocket unavailable, switching to long-polling');
      this.usePolling = true;
      
      // Add CSS class to hide online status
      document.body.classList.add('polling-mode');
      
      // Force all contacts offline (only if contacts are loaded)
      if (this.contacts && this.contacts.length > 0) {
        this.contacts = this.contacts.map(c => ({...c, is_online: 0}));
        this.renderContactList();
      }
      
      // Hide status in chat header if chat is open
      const statusEl = $('#chat-header-status');
      if (statusEl) {
        statusEl.textContent = '';
        statusEl.className = 'chat-header-status';
      }
      
      this.startPolling();
    } else if (!this.usePolling) {
      this.scheduleReconnect();
    }
  }

  scheduleReconnect() {
    setTimeout(() => this.connectWS(), this.reconnectDelay);
    this.reconnectDelay = Math.min(this.reconnectDelay * 2, this.maxReconnect);
  }

  // ── Long Polling Fallback ─────────────────────────────────
  async startPolling() {
    if (this.pollingTimer) return;

    // Fetch the last message ID from server so we don't re-fetch old messages
    if (this.lastMsgId === 0) {
      try {
        const r = await API.call('last_msg_id');
        if (r.ok && r.last_id) {
          this.lastMsgId = r.last_id;
        }
      } catch (e) {
        console.warn('[POLLING] Could not fetch last_msg_id:', e);
      }
    }

    this.poll();
  }

  async poll() {
    if (!this.usePolling) return;
    
    if (!API.token) {
      console.error('[POLLING] No token available');
      return;
    }
    
    try {
      // Send token both in header AND query param (some servers strip headers)
      const url = _base + '/polling.php?action=poll&last_id=' + this.lastMsgId + '&timeout=20&token=' + encodeURIComponent(API.token);
      const res = await fetch(url, {
        headers: {'Authorization': `Bearer ${API.token}`}
      });
      const data = await res.json();
      
      if (data.ok) {
        // Process new messages
        if (data.messages && data.messages.length > 0) {
          for (const msg of data.messages) {
            const msgId = parseInt(msg.id);
            
            // Update lastMsgId BEFORE processing to prevent duplicates
            if (msgId > this.lastMsgId) {
              this.lastMsgId = msgId;
              this.onIncomingMessage(msg);
            }
          }
        }
        
        // Process read receipts
        if (data.read_receipts && data.read_receipts.length > 0) {
          for (const receipt of data.read_receipts) {
            this.updateMessageStatus(receipt.id, 'read', receipt.read_at);
          }
        }
      } else if (data.error) {
        console.error('[POLLING] Error:', data.error, data.debug || '');
        if (data.error === 'Unauthorized' || data.error === 'Invalid token') {
          // Token expired — force login screen
          this.stopPolling();
          this.forceLogout();
          return;
        }
      }
    } catch (e) {
      console.error('[POLLING] Error:', e);
    }
    
    // Continue polling — 2s interval for short polling on shared hosting
    this.pollingTimer = setTimeout(() => this.poll(), 2000);
  }

  updateMessageStatus(msgId, status, timestamp) {
    // Update status icon in UI
    const statusEl = $(`#status-${msgId}`);
    if (statusEl) {
      statusEl.className = 'msg-status ' + status;
      
      // Use SVG icons to match initial render
      if (status === 'read') {
        statusEl.innerHTML = statusIconRead();
      } else if (status === 'delivered') {
        statusEl.innerHTML = statusIconDelivered();
      } else {
        statusEl.innerHTML = statusIconSent();
      }
    }
    
    // Update in messages array
    for (const userId in this.messages) {
      const msg = this.messages[userId].find(m => m.id == msgId);
      if (msg) {
        if (status === 'read') msg.read_at = timestamp;
        if (status === 'delivered') msg.delivered_at = timestamp;
        break;
      }
    }
  }

  stopPolling() {
    if (this.pollingTimer) {
      clearTimeout(this.pollingTimer);
      this.pollingTimer = null;
    }
  }

  wsSend(data) {
    if (this.ws && this.ws.readyState === WebSocket.OPEN) {
      this.ws.send(JSON.stringify(data));
      return true;
    }
    return false;
  }

  onWSMessage(msg) {
    switch (msg.type) {
      case 'auth_success':
        this.wsReady = true;
        this.me = msg.user;
        localStorage.setItem('sc_user', JSON.stringify(this.me));
        this.renderMyAvatar();
        break;

      case 'auth_error':
        console.warn('[WS] Auth error:', msg.message);
        // Token expired — force re-login
        this.logout();
        break;

      case 'message':
        this.onIncomingMessage(msg);
        break;

      case 'delivered':
        this.markDelivered(msg.msg_id);
        break;

      case 'typing':
        this.showTyping(msg.from);
        break;

      case 'read':
        this.markAllRead(msg.from);
        break;

      case 'presence':
        // Ignore presence updates when using polling
        if (!this.usePolling) {
          this.updatePresence(msg.user_id, msg.online, msg.last_seen);
        }
        break;

      case 'kicked':
        this.logout();
        break;
    }
  }

  // ── Contacts ──────────────────────────────────────────────
  async loadContacts() {
    const r = await API.call('contacts');
    if (!r.ok) {
      console.error('[CONTACTS] Failed to load:', r.error);
      // If unauthorized, force login screen — don't show empty contacts
      if (r.error === 'Unauthorized') {
        this.forceLogout();
        return;
      }
      this.contacts = [];
      this.renderContactList();
      return;
    }
    
    this.contacts = r.contacts || [];
    
    // Force offline status when using polling
    if (this.usePolling) {
      this.contacts = this.contacts.map(c => ({...c, is_online: 0}));
    }
    
    this.renderContactList();
  }

  renderContactList(filter = '') {
    const list = $('#contact-list');
    const empty = $('#empty-contacts');
    
    if (!list) {
      console.error('[CONTACTS] Contact list element not found!');
      return;
    }
    
    if (!this.contacts || this.contacts.length === 0) {
      console.warn('[CONTACTS] No contacts to render!');
      if (empty) {
        empty.classList.remove('hidden');
        list.innerHTML = '';
        list.appendChild(empty);
      }
      return;
    }
    
    list.innerHTML = '';

    let shown = this.contacts.filter(c =>
      !filter || c.contact_name.toLowerCase().includes(filter.toLowerCase()) ||
      c.phone.includes(filter)
    );

    if (shown.length === 0) {
      if (empty) {
        empty.classList.remove('hidden');
        list.appendChild(empty);
      }
      return;
    }

    if (empty) {
      empty.classList.add('hidden');
    }

    shown.forEach(c => {
      const uid   = c.id;
      const name  = c.contact_name || c.name;
      const unread = this.unread[uid] || c.unread || 0;
      const isOnline = this.usePolling ? false : c.is_online; // Hide online status when using polling

      const item = document.createElement('div');
      item.className = 'contact-item' + (this.activeUser?.id == uid ? ' active' : '');
      item.dataset.uid = uid;

      const avWrapper = document.createElement('div');
      avWrapper.className = 'avatar' + (isOnline ? ' avatar-online' : '');
      avWrapper.innerHTML = makeAvatar(name, c.avatar);
      // Fix nested avatar
      avWrapper.innerHTML = `<div style="position:relative;width:38px;height:38px">
        ${makeAvatar(name, c.avatar, 38)}
        ${isOnline ? '<span style="position:absolute;bottom:1px;right:1px;width:10px;height:10px;background:#49bf6e;border-radius:50%;border:2px solid #2b3a4a;"></span>' : ''}
      </div>`;

      item.innerHTML = `
        <div style="position:relative;width:38px;height:38px;flex-shrink:0">
          ${makeAvatar(name, c.avatar, 38)}
          ${isOnline ? '<span style="position:absolute;bottom:1px;right:1px;width:10px;height:10px;background:#49bf6e;border-radius:50%;border:2px solid #2b3a4a;display:block;"></span>' : ''}
        </div>
        <div class="contact-item-info">
          <div class="contact-item-top">
            <span class="contact-item-name">${esc(name)}</span>
            <span class="contact-item-time" id="last-time-${uid}"></span>
          </div>
          <div class="contact-item-bottom">
            <span class="contact-item-preview" id="preview-${uid}"></span>
            ${unread > 0 ? `<span class="unread-badge" id="badge-${uid}">${unread}</span>` : `<span id="badge-${uid}" class="unread-badge hidden">${unread}</span>`}
          </div>
        </div>`;

      item.onclick = () => this.openChat({id: uid, name, phone: c.phone, avatar: c.avatar});
      list.appendChild(item);
    });
  }

  filterContacts(q) { this.renderContactList(q); }

  // ── Open chat ─────────────────────────────────────────────
  async openChat(user) {
    this.activeUser = user;

    // Sidebar active state
    $$('.contact-item').forEach(el => el.classList.remove('active'));
    $(`.contact-item[data-uid="${user.id}"]`)?.classList.add('active');

    // Clear unread
    this.unread[user.id] = 0;
    this.updateBadge(user.id);

    // Header
    const name = user.name;
    const contact = this.contacts.find(c => c.id == user.id);
    const displayName = contact?.contact_name || name;

    $('#chat-welcome').classList.add('hidden');
    $('#chat-header').classList.remove('hidden');
    $('#messages-wrap').classList.remove('hidden');
    $('#composer').classList.remove('hidden');
    this.clearReply(); // clear any pending reply when switching chats

    $('#chat-header-avatar').innerHTML = makeAvatar(displayName, user.avatar, 38);
    $('#chat-header-name').textContent = displayName;
    
    // Hide presence when using polling
    if (this.usePolling) {
      $('#chat-header-status').textContent = '';
      $('#chat-header-status').className = 'chat-header-status';
    } else {
      this.updatePresenceHeader(user.id, !!contact?.is_online, contact?.last_seen);
    }

    // Mobile: hide sidebar
    if (window.innerWidth <= 700) {
      $('.sidebar').classList.add('hidden-mobile');
    }

    // Focus input
    setTimeout(() => $('#composer-input').focus(), 100);

    // Load messages - always reload to get latest
    this.messages[user.id] = [];
    this.msgPage[user.id]  = 1;
    await this.fetchMessages(user.id, 1, false);
    
    // Setup Intersection Observer for read receipts
    this.setupMessageObserver();
  }

  closeChatMobile() {
    $('.sidebar').classList.remove('hidden-mobile');
    this.activeUser = null;
    $('#chat-header').classList.add('hidden');
    $('#messages-wrap').classList.add('hidden');
    $('#composer').classList.add('hidden');
    $('#chat-welcome').classList.remove('hidden');
    
    // Disconnect observer when closing chat
    if (this.messageObserver) {
      this.messageObserver.disconnect();
      this.messageObserver = null;
    }
  }

  // ── Setup Intersection Observer for read receipts ─────────
  setupMessageObserver() {
    // Disconnect existing observer
    if (this.messageObserver) {
      this.messageObserver.disconnect();
    }

    // Create new observer
    this.messageObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
          // Message is visible (at least 50%)
          const row = entry.target;
          const msgId = row.dataset.msgId;
          const isSent = row.classList.contains('sent');
          
          // Only mark received messages as read
          if (!isSent && msgId && this.unreadMessages.has(msgId)) {
            this.unreadMessages.delete(msgId);
            this.markMessageAsRead(msgId);
          }
        }
      });
    }, {
      root: $('#messages-wrap'),
      threshold: 0.5 // At least 50% visible
    });

    // Observe all received message rows
    $$('#messages-list .msg-row.recv').forEach(row => {
      const msgId = row.dataset.msgId;
      if (msgId) {
        this.unreadMessages.add(msgId);
        this.messageObserver.observe(row);
      }
    });
  }

  markMessageAsRead(msgId) {
    if (!this.activeUser) return;
    
    // Send read receipt to server
    if (this.usePolling) {
      this.markAsReadViaPolling([msgId]);
    } else {
      this.wsSend({type: 'read', from: this.activeUser.id});
    }
  }

  // ── Messages ──────────────────────────────────────────────
  async fetchMessages(userId, page, prepend = false) {
    const wrap = $('#messages-wrap');
    const list = $('#messages-list');

    if (!prepend) {
      list.innerHTML = '<div class="msgs-loading"><div class="spinner"></div></div>';
    }

    const r = await API.call('messages', {user_id: userId, page});
    if (!r.ok) return;

    const msgs = r.messages;
    if (!this.messages[userId]) this.messages[userId] = [];

    // If no messages returned, we've reached the end
    if (msgs.length === 0 && prepend) {
      return; // No more old messages
    }

    if (prepend) {
      this.messages[userId] = msgs.concat(this.messages[userId]);
    } else {
      this.messages[userId] = msgs;
    }

    // Update lastMsgId to prevent fetching old messages via polling
    if (msgs.length > 0) {
      const maxId = Math.max(...msgs.map(m => parseInt(m.id)));
      this.lastMsgId = Math.max(this.lastMsgId, maxId);
    }

    if (prepend) {
      // Anchor scroll: save height before render, restore after
      const prevScrollH = wrap.scrollHeight;
      const prevScrollTop = wrap.scrollTop;
      this.renderMessages(userId);
      // Restore position so user stays at same message
      requestAnimationFrame(() => {
        wrap.scrollTop = prevScrollTop + (wrap.scrollHeight - prevScrollH);
      });
    } else {
      this.renderMessages(userId);
      this.scrollToBottom(false);
    }
  }

  async loadOlderMessages() {
    if (!this.activeUser) return;
    const uid = this.activeUser.id;
    
    // Prevent multiple simultaneous loads
    if (this.loadingOlder) return;
    this.loadingOlder = true;
    
    const page = (this.msgPage[uid] || 1) + 1;
    this.msgPage[uid] = page;
    await this.fetchMessages(uid, page, true);
    
    this.loadingOlder = false;
  }

  renderMessages(userId) {
    if (!this.activeUser || this.activeUser.id != userId) return;
    const list = $('#messages-list');
    const msgs = this.messages[userId] || [];

    list.innerHTML = '';
    let lastDate = null;
    let lastSender = null;

    msgs.forEach((m, i) => {
      // Date divider
      const msgDate = formatDate(m.created_at);
      if (msgDate !== lastDate) {
        const div = document.createElement('div');
        div.className = 'msg-date-divider';
        div.innerHTML = `<span>${esc(msgDate)}</span>`;
        list.appendChild(div);
        lastDate = msgDate;
        lastSender = null;
      }

      const isSent = m.sender_id == this.me.id;
      const isNewGroup = m.sender_id !== lastSender;
      lastSender = m.sender_id;

      const row = document.createElement('div');
      row.className = `msg-row ${isSent ? 'sent' : 'recv'}${isNewGroup ? ' new-group' : ''}`;
      row.dataset.msgId = m.id;
      row.innerHTML = this.renderBubble(m, isSent);
      list.appendChild(row);
    });
  }

  renderBubble(m, isSent) {
    let contentHtml = '';

    // ── Reply quote ───────────────────────────────────────────
    if (m.reply_to_id) {
      const rName = esc(m.reply_sender_name || '');
      let rText = '';
      if (m.reply_msg_type === 'image')       rText = '📷 Photo';
      else if (m.reply_msg_type === 'video')  rText = '🎥 Video';
      else if (m.reply_msg_type === 'file')   rText = '📎 ' + esc(m.reply_file_name || 'File');
      else rText = esc((m.reply_content || '').substring(0, 100));

      contentHtml += `<div class="reply-quote" data-reply-target="msg-${esc(String(m.reply_to_id))}">
        <div class="reply-quote-name">${rName}</div>
        <div class="reply-quote-text">${rText}</div>
      </div>`;
    }

    if (m.msg_type === 'image') {
      const imgSrc = m.thumb || m.file_path;
      const fullSrc = m.file_path;
      contentHtml += `<img class="msg-image" src="${esc(imgSrc)}" data-full="${esc(fullSrc)}" alt="Image" loading="lazy">`;
      if (m.content) contentHtml += `<div>${esc(m.content)}</div>`;
    } else if (m.msg_type === 'video' || (m.msg_type === 'file' && /\.(mp4|mov|avi|webm|mkv)$/i.test(m.file_name || m.file_path || ''))) {
      contentHtml += `
        <div class="msg-video" data-src="${esc(m.file_path)}">
          <video class="msg-video-thumb" src="${esc(m.file_path)}#t=0.5" preload="metadata" playsinline muted></video>
          <div class="msg-video-play">
            <svg viewBox="0 0 24 24" fill="white" width="36" height="36"><circle cx="12" cy="12" r="12" fill="rgba(0,0,0,0.5)"/><polygon points="10,8 18,12 10,16" fill="white"/></svg>
          </div>
          <div class="msg-video-dur" id="vdur-${esc(String(m.id))}"></div>
        </div>`;
      if (m.content) contentHtml += `<div>${esc(m.content)}</div>`;
    } else if (m.msg_type === 'file') {
      const ext = (m.file_name || '').split('.').pop().toLowerCase();
      contentHtml += `<a class="msg-file" href="${esc(m.file_path)}" target="_blank" download="${esc(m.file_name)}">
        <div class="msg-file-icon">${fileIcon(ext)}</div>
        <div class="msg-file-info">
          <div class="msg-file-name">${esc(m.file_name || 'File')}</div>
          <div class="msg-file-size">${formatSize(m.file_size)}</div>
        </div>
      </a>`;
    } else {
      // Text — convert URLs and newlines
      const textContent = linkify(esc(m.content || '')).replace(/\n/g, '<br>');
      const rtl = isRTL(m.content || '');
      contentHtml += rtl
        ? `<div dir="rtl" class="msg-text-rtl">${textContent}</div>`
        : `<div>${textContent}</div>`;
    }

    const status = isSent ? statusIcon(m) : '';
    const bubbleRtl = isRTL(m.content || '') ? ' rtl' : '';

    const replyBtn = `<button class="msg-reply-btn" title="Reply" aria-label="Reply">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
    </button>`;

    // replyBtn is placed outside the bubble (as a sibling) via renderRow
    return `${replyBtn}<div class="msg-bubble${bubbleRtl}" id="msg-${m.id}">
      ${contentHtml}
      <div class="msg-meta">
        <span class="msg-time">${formatTime(m.created_at)}</span>
        ${isSent ? `<span class="msg-status ${m.read_at ? 'read' : m.delivered_at ? 'delivered' : 'sent'}" id="status-${m.id}">${statusIcon(m)}</span>` : ''}
      </div>
    </div>`;
  }

  scrollToBottom(smooth = true) {
    const wrap = $('#messages-wrap');
    if (!wrap) return;
    requestAnimationFrame(() => {
      wrap.scrollTo({top: wrap.scrollHeight, behavior: smooth ? 'smooth' : 'instant'});
    });
  }

  // ── Send messages ─────────────────────────────────────────
  sendTextMessage() {
    const input = $('#composer-input');
    const text  = input.innerText.trim();
    if (!text || !this.activeUser) return;

    input.innerText = '';
    input.focus();

    const clientId  = 'c' + (++this.clientMsgId);
    const userId    = this.activeUser.id;
    const replyTo   = this.replyTo ? { ...this.replyTo } : null;

    // Clear reply bar immediately
    this.clearReply();

    // Optimistic bubble
    const tempMsg = {
      id:           clientId,
      sender_id:    this.me.id,
      receiver_id:  userId,
      msg_type:     'text',
      content:      text,
      created_at:   new Date().toISOString(),
      delivered_at: null,
      read_at:      null,
      _pending:     true,
      // Carry reply data for optimistic rendering
      reply_to_id:           replyTo?.id        ?? null,
      reply_sender_name:     replyTo?.sender_name ?? null,
      reply_content:         replyTo?.content    ?? null,
      reply_msg_type:        replyTo?.msg_type   ?? null,
      reply_file_name:       replyTo?.file_name  ?? null,
    };

    if (!this.messages[userId]) this.messages[userId] = [];
    this.messages[userId].push(tempMsg);
    this.addBubble(userId, tempMsg, true);
    this.scrollToBottom();

    // Use polling if WebSocket unavailable
    if (this.usePolling) {
      this.sendViaPolling(userId, text, 'text', clientId, {}, replyTo?.id ?? null);
    } else {
      this.wsSend({
        type:          'message',
        to:            userId,
        content:       text,
        msg_type:      'text',
        client_msg_id: clientId,
        reply_to_id:   replyTo?.id ?? null,
      });
    }
  }

  async sendViaPolling(to, content, msgType, clientId, fileData = {}, replyToId = null) {
    try {
      const url = _base + '/polling.php?action=send&token=' + encodeURIComponent(API.token);
      const body = { to, content, msg_type: msgType, ...fileData };
      if (replyToId) body.reply_to_id = replyToId;
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${API.token}`
        },
        body: JSON.stringify(body)
      });
      
      const data = await res.json();
      
      if (data.ok && data.message) {
        // Update optimistic message with real server data
        const userId = to;
        const idx = this.messages[userId]?.findIndex(m => m.id === clientId);
        if (idx >= 0) {
          this.messages[userId][idx] = data.message;
          // Re-render the bubble completely to show reply quote
          const row = document.querySelector(`[data-msg-id="${clientId}"]`);
          if (row) {
            const isSent = data.message.sender_id == this.me.id;
            row.dataset.msgId = data.message.id;
            row.innerHTML = this.renderBubble(data.message, isSent);
          }
        }
        this.lastMsgId = Math.max(this.lastMsgId, parseInt(data.message.id));
        this.scrollToBottom();
      } else {
        console.error('[POLLING] Send failed:', data.error);
      }
    } catch (e) {
      console.error('[POLLING] Send error:', e);
    }
  }

  addBubble(userId, msg, scrollDown = false) {
    if (!this.activeUser || this.activeUser.id != userId) return;
    const list = $('#messages-list');
    const isSent = msg.sender_id == this.me.id;

    // Remove typing indicator if present
    const typing = list.querySelector('.typing-row');
    if (typing) typing.remove();

    const row = document.createElement('div');
    row.className = `msg-row ${isSent ? 'sent' : 'recv'} new-group`;
    row.dataset.msgId = msg.id;
    row.innerHTML = this.renderBubble(msg, isSent);
    list.appendChild(row);

    // Observe new received messages for read receipts
    if (!isSent && this.messageObserver) {
      this.unreadMessages.add(msg.id);
      this.messageObserver.observe(row);
    }

    // Re-add typing if active
    if (this.typingActive) this.showTypingBubble();

    if (scrollDown) this.scrollToBottom();
  }

  // ── Incoming messages ─────────────────────────────────────
  onIncomingMessage(msg) {
    // Normalize message format (polling uses sender_id/receiver_id, WebSocket uses from/to)
    const fromId = msg.from || msg.sender_id;
    const toId   = msg.to || msg.receiver_id;
    const uid    = fromId == this.me?.id ? toId : fromId;

    // Update stored message if it was an optimistic one
    if (msg.client_msg_id) {
      const stored = this.messages[uid];
      if (stored) {
        const idx = stored.findIndex(m => m.id === msg.client_msg_id);
        if (idx !== -1) {
          stored[idx] = {...stored[idx], id: msg.id, delivered_at: msg.delivered_at};
          const row = document.querySelector(`[data-msg-id="${msg.client_msg_id}"]`);
          if (row) row.dataset.msgId = msg.id;
          const bubble = $(`#msg-${msg.client_msg_id}`);
          if (bubble) bubble.id = `msg-${msg.id}`;
          return;
        }
      }
    }

    // New incoming message from another user
    if (fromId != this.me?.id) {
      if (!this.messages[fromId]) this.messages[fromId] = [];
      
      // Check if message already exists (prevent duplicates)
      const exists = this.messages[fromId].some(m => m.id === msg.id);
      if (exists) {
        return; // Skip duplicate
      }
      
      this.messages[fromId].push(msg);

      if (this.activeUser?.id == fromId) {
        this.addBubble(fromId, msg, true);
        this.scrollToBottom();
        // Don't mark as read immediately - let Intersection Observer handle it
      } else {
        // Only count as unread if the message hasn't been read already
        if (!msg.read_at) {
          this.unread[fromId] = (this.unread[fromId] || 0) + 1;
          this.updateBadge(fromId);
          this.playNotification();
          
          // Show desktop notification
          const sender = this.contacts.find(c => c.id == fromId);
          const senderName = sender?.contact_name || sender?.name || 'Someone';
          let notifBody = '';
          if (msg.msg_type === 'image') notifBody = '📷 Photo';
          else if (msg.msg_type === 'video') notifBody = '🎥 Video';
          else if (msg.msg_type === 'file') notifBody = '📎 ' + (msg.file_name || 'File');
          else notifBody = (msg.content || '').substring(0, 100);
          
          this.showNotification(senderName, notifBody, sender?.avatar);
        }
      }

      // Update contact preview
      this.updateContactPreview(fromId, msg);
    }
  }

  async markAsReadViaPolling(msgIds) {
    try {
      const url = _base + '/polling.php?action=read&token=' + encodeURIComponent(API.token);
      await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${API.token}`
        },
        body: JSON.stringify({ 
          sender_id: this.activeUser?.id  // Mark all from this sender
        })
      });
    } catch (e) {
      console.error('[POLLING] Mark read error:', e);
    }
  }

  // ── Delivery / read ───────────────────────────────────────
  markDelivered(msgId) {
    const el = $(`#status-${msgId}`);
    if (el) {
      el.className = 'msg-status delivered';
      el.innerHTML = statusIconDelivered();
    }
  }

  markAllRead(fromId) {
    // Mark all sent messages to this user as read
    if (!this.messages[fromId]) return;
    this.messages[fromId].forEach(m => {
      if (m.sender_id == this.me.id) {
        m.read_at = new Date().toISOString();
        const el = $(`#status-${m.id}`);
        if (el) { el.className = 'msg-status read'; el.innerHTML = statusIconRead(); }
      }
    });
  }

  // ── Typing ────────────────────────────────────────────────
  typingTimeout = null;
  onTyping() {
    if (!this.activeUser) return;
    this.wsSend({type: 'typing', to: this.activeUser.id});
  }

  typingActive = false;
  showTyping(fromId) {
    if (this.activeUser?.id != fromId) return;
    clearTimeout(this.typingTimeout);
    if (!this.typingActive) {
      this.typingActive = true;
      this.showTypingBubble();
    }
    this.typingTimeout = setTimeout(() => {
      this.typingActive = false;
      this.removeTypingBubble();
    }, 3000);
  }

  showTypingBubble() {
    this.removeTypingBubble();
    const list = $('#messages-list');
    if (!list) return;
    const row = document.createElement('div');
    row.className = 'msg-row recv typing-row';
    row.innerHTML = `<div class="typing-indicator"><div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div></div>`;
    list.appendChild(row);
    this.scrollToBottom();
  }

  removeTypingBubble() {
    $('.typing-row')?.remove();
  }

  // ── Presence ─────────────────────────────────────────────
  updatePresence(userId, online, lastSeen) {
    // Update contact list
    const contact = this.contacts.find(c => c.id == userId);
    if (contact) { contact.is_online = online; contact.last_seen = lastSeen; }

    // Online dot on contact item
    const item = $(`.contact-item[data-uid="${userId}"]`);
    if (item) {
      const dot = item.querySelector('span[style*="background:#49bf6e"]');
      if (online && !dot) {
        const wrap = item.querySelector('[style*="position:relative"]');
        if (wrap) {
          const d = document.createElement('span');
          d.style.cssText = 'position:absolute;bottom:1px;right:1px;width:10px;height:10px;background:#49bf6e;border-radius:50%;border:2px solid #2b3a4a;display:block;';
          wrap.appendChild(d);
        }
      } else if (!online && dot) { dot.remove(); }
    }

    // Header if chatting with this user
    if (this.activeUser?.id == userId) {
      this.updatePresenceHeader(userId, online, lastSeen);
    }
  }

  updatePresenceHeader(userId, online, lastSeen) {
    const el = $('#chat-header-status');
    if (!el) return;
    
    // Hide online status when using polling
    if (this.usePolling) {
      el.textContent = '';
      el.className = 'chat-header-status';
      return;
    }
    
    if (online) {
      el.textContent = 'online';
      el.className = 'chat-header-status online';
    } else {
      el.textContent = lastSeen ? 'last seen ' + formatRelative(lastSeen) : 'offline';
      el.className = 'chat-header-status';
    }
  }

  updateBadge(userId) {
    const count = this.unread[userId] || 0;
    const el = $(`#badge-${userId}`);
    if (!el) return;
    if (count > 0) { el.textContent = count > 99 ? '99+' : count; el.classList.remove('hidden'); }
    else { el.classList.add('hidden'); }
  }

  updateContactPreview(userId, msg) {
    const el = $(`#preview-${userId}`);
    if (!el) return;
    const preview = msg.msg_type === 'image' ? '📷 Photo'
                  : msg.msg_type === 'file'  ? '📎 ' + (msg.file_name || 'File')
                  : (msg.content || '').substring(0, 40);
    el.textContent = preview;
  }

  // ── File upload ───────────────────────────────────────────
  async uploadAndSend(file) {
    if (!this.activeUser) return;

    if (file.size > 50 * 1024 * 1024) {
      alert('File too large (max 50 MB)');
      return;
    }

    this.showUploadToast(file.name);

    let result;
    try {
      result = await API.upload(file, (pct) => this.updateToastProgress(pct));
    } catch (e) {
      this.hideUploadToast();
      alert('Upload failed: ' + e.message);
      return;
    }

    this.hideUploadToast();

    if (!result.ok) { alert('Upload error: ' + result.error); return; }

    const clientId = 'c' + (++this.clientMsgId);
    const userId   = this.activeUser.id;
    const replyTo  = this.replyTo ? { ...this.replyTo } : null;
    this.clearReply();

    const tempMsg = {
      id:          clientId,
      sender_id:   this.me.id,
      receiver_id: userId,
      msg_type:    result.msg_type,
      content:     '',
      file_path:   result.file_path,
      file_name:   result.file_name,
      file_size:   result.file_size,
      thumb:       result.thumb,
      created_at:  new Date().toISOString(),
      reply_to_id:       replyTo?.id        ?? null,
      reply_sender_name: replyTo?.sender_name ?? null,
      reply_content:     replyTo?.content    ?? null,
      reply_msg_type:    replyTo?.msg_type   ?? null,
      reply_file_name:   replyTo?.file_name  ?? null,
    };

    if (!this.messages[userId]) this.messages[userId] = [];
    this.messages[userId].push(tempMsg);
    this.addBubble(userId, tempMsg, true);

    if (this.usePolling) {
      this.sendViaPolling(userId, '', result.msg_type, clientId, {
        file_path:  result.file_path,
        file_name:  result.file_name,
        file_size:  result.file_size,
        thumb:      result.thumb,
      }, replyTo?.id ?? null);
    } else {
      this.wsSend({
        type:          'message',
        to:            userId,
        msg_type:      result.msg_type,
        content:       '',
        file_path:     result.file_path,
        file_name:     result.file_name,
        file_size:     result.file_size,
        thumb:         result.thumb,
        client_msg_id: clientId,
      });
    }

    // Reset input
    $('#file-input').value = '';
  }

  // ── Emoji picker ──────────────────────────────────────────
  buildEmojiPicker() {
    const picker  = $('#emoji-picker');
    const cats    = Object.keys(EMOJIS);
    const catHtml = cats.map((cat, i) =>
      `<button class="emoji-cat-btn${i===0?' active':''}" data-cat="${esc(cat)}">${cat}</button>`
    ).join('');

    const gridsHtml = cats.map((cat, i) =>
      `<div class="emoji-grid" id="egrid-${i}" ${i>0?'style="display:none"':''}>
        ${EMOJIS[cat].map(e => `<button class="emoji-btn" data-emoji="${esc(e)}">${e}</button>`).join('')}
      </div>`
    ).join('');

    picker.innerHTML = `<div class="emoji-categories">${catHtml}</div>${gridsHtml}`;

    picker.addEventListener('click', (e) => {
      e.stopPropagation();
      const btn   = e.target.closest('.emoji-btn');
      const catBtn = e.target.closest('.emoji-cat-btn');

      if (btn) {
        this.insertEmoji(btn.dataset.emoji);
        return;
      }

      if (catBtn) {
        $$('.emoji-cat-btn', picker).forEach(b => b.classList.remove('active'));
        catBtn.classList.add('active');
        const cat = catBtn.dataset.cat;
        const idx = cats.indexOf(cat);
        $$('.emoji-grid', picker).forEach((g, i) => g.style.display = i === idx ? '' : 'none');
      }
    });
  }

  toggleEmojiPicker() {
    const p = $('#emoji-picker');
    if (this._emojiOpen) {
      this.closeEmojiPicker();
    } else {
      p.classList.remove('hidden');
      this._emojiOpen = true;
    }
  }

  closeEmojiPicker() {
    $('#emoji-picker').classList.add('hidden');
    this._emojiOpen = false;
  }

  insertEmoji(emoji) {
    const input = $('#composer-input');
    input.focus();
    document.execCommand('insertText', false, emoji);
  }

  // ── Modals ────────────────────────────────────────────────
  openModal(id) {
    $(`#${id}`).classList.remove('hidden');
    const firstInput = $(`#${id} input`);
    if (firstInput) setTimeout(() => firstInput.focus(), 50);
  }

  closeModal(id) {
    $(`#${id}`)?.classList.add('hidden');
    // Reset errors
    $$(`#${id} .form-error`).forEach(e => e.classList.add('hidden'));
    $$(`#${id} .form-success`).forEach(e => e.classList.add('hidden'));
    $$(`#${id} input`).forEach(i => { if (!i.disabled) i.value = ''; });
  }

  async doAddContact() {
    const phone  = $('#add-phone').value.trim();
    const name   = $('#add-name').value.trim();
    const errEl  = $('#add-contact-error');
    const okEl   = $('#add-contact-success');

    errEl.classList.add('hidden');
    okEl.classList.add('hidden');

    if (!phone || !name) { errEl.textContent = 'Phone and name are required'; errEl.classList.remove('hidden'); return; }

    const btn = $('#btn-confirm-add-contact');
    btn.disabled = true;
    btn.textContent = 'Adding…';

    const r = await API.call('add_contact', {phone, name});

    btn.disabled = false;
    btn.textContent = 'Add Contact';

    if (!r.ok) { errEl.textContent = r.error; errEl.classList.remove('hidden'); return; }

    okEl.textContent = `${name} added successfully!`;
    okEl.classList.remove('hidden');

    // Refresh contacts
    await this.loadContacts();
    setTimeout(() => this.closeModal('modal-add-contact'), 1200);
  }

  openProfileModal() {
    if (!this.me) return;
    $('#profile-name').value  = this.me.name || '';
    $('#profile-phone').value = this.me.phone || '';
    this.openModal('modal-profile');
  }

  async doSaveProfile() {
    const name   = $('#profile-name').value.trim();
    const errEl  = $('#profile-error');
    const okEl   = $('#profile-success');

    errEl.classList.add('hidden');
    okEl.classList.add('hidden');

    if (!name) { errEl.textContent = 'Name cannot be empty'; errEl.classList.remove('hidden'); return; }

    const btn = $('#btn-save-profile');
    btn.disabled = true;

    const r = await API.call('update_profile', {name});
    btn.disabled = false;

    if (!r.ok) { errEl.textContent = r.error; errEl.classList.remove('hidden'); return; }

    this.me = r.user;
    localStorage.setItem('sc_user', JSON.stringify(this.me));
    this.renderMyAvatar();
    okEl.textContent = 'Profile updated!';
    okEl.classList.remove('hidden');
  }

  // ── Lightbox ──────────────────────────────────────────────
  openLightbox(src, type = 'image') {
    const lb    = $('#lightbox');
    const img   = $('#lightbox-img');
    const video = $('#lightbox-video');

    if (type === 'video') {
      img.style.display   = 'none';
      img.src             = '';
      video.style.display = '';
      video.src           = src;
      video.play().catch(() => {});
    } else {
      video.pause();
      video.src           = '';
      video.style.display = 'none';
      img.style.display   = '';
      img.src             = src;
    }

    lb.classList.remove('hidden');
  }

  closeLightbox() {
    const video = $('#lightbox-video');
    video.pause();
    video.src = '';
    video.style.display = 'none';
    $('#lightbox-img').style.display = 'none';
    $('#lightbox-img').src = '';
    $('#lightbox').classList.add('hidden');
  }

  // ── Drop overlay ──────────────────────────────────────────
  dropEl = null;
  showDropOverlay() {
    if (!this.activeUser) return;
    if (!this.dropEl) {
      this.dropEl = document.createElement('div');
      this.dropEl.className = 'drop-overlay';
      this.dropEl.innerHTML = '<span>Drop to send</span>';
      $('#chat-area').appendChild(this.dropEl);
    }
    requestAnimationFrame(() => this.dropEl.classList.add('active'));
  }

  hideDropOverlay() {
    this.dropEl?.classList.remove('active');
  }

  // ── Upload toast ──────────────────────────────────────────
  showUploadToast(name) {
    const toast = $('#upload-toast');
    $('#upload-toast-text').textContent = `Uploading ${name}…`;
    $('#toast-bar').style.width = '0';
    toast.classList.remove('hidden');
  }

  updateToastProgress(pct) {
    $('#toast-bar').style.width = (pct * 100) + '%';
  }

  hideUploadToast() {
    $('#upload-toast').classList.add('hidden');
  }

  // ── Notification sound & push ────────────────────────────
  async requestNotificationPermission() {
    if ('Notification' in window && Notification.permission === 'default') {
      await Notification.requestPermission();
    }
  }

  showNotification(title, body, icon) {
    // Check if notifications are supported and permitted
    if (!('Notification' in window)) {
      console.log('[NOTIFICATION] Not supported');
      return;
    }

    if (Notification.permission === 'granted') {
      try {
        const notification = new Notification(title, {
          body: body,
          icon: icon || _base + '/icon-192.png',
          badge: _base + '/icon-192.png',
          tag: 'kabootar-message',
          renotify: true,
          requireInteraction: false,
          silent: false
        });

        // Close notification after 5 seconds
        setTimeout(() => notification.close(), 5000);

        // Focus window when notification is clicked
        notification.onclick = () => {
          window.focus();
          notification.close();
        };
      } catch (e) {
        console.error('[NOTIFICATION] Failed to show:', e);
      }
    }
  }

  playNotification() {
    try {
      // Request permission if needed
      if (Notification.permission === 'default') {
        Notification.requestPermission();
      }
      
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.frequency.value = 880;
      osc.type = 'sine';
      gain.gain.setValueAtTime(0.15, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.3);
      
    } catch (e) {
      console.error('[NOTIFICATION] Failed:', e);
    }
  }
}

// ── Pure helpers ──────────────────────────────────────────────
function statusIcon(m) {
  if (m.read_at)      return statusIconRead();
  if (m.delivered_at) return statusIconDelivered();
  return statusIconSent();
}

function statusIconSent() {
  return `<svg viewBox="0 0 16 11" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 6 5 10 15 1"/></svg>`;
}
function statusIconDelivered() {
  return `<svg viewBox="0 0 16 11" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 6 5 10 15 1"/><polyline points="5 6 9 10 15 3" opacity=".6"/></svg>`;
}
function statusIconRead() {
  return `<svg viewBox="0 0 16 11" fill="currentColor"><path d="M1 6l4 4L15 1M5 6l4 4 6-7" stroke="currentColor" stroke-width="2" fill="none"/></svg>`;
}

function fileIcon(ext) {
  const type = ext?.toLowerCase();
  if (['pdf'].includes(type)) return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>`;
  if (['zip','rar'].includes(type)) return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>`;
  if (['mp4','mov','avi'].includes(type)) return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>`;
  if (['mp3','wav','ogg'].includes(type)) return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>`;
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>`;
}

function linkify(text) {
  // Safe linkify: since input is already HTML-escaped by esc(),
  // URLs won't contain raw quotes. But we double-encode the href
  // attribute value to prevent attribute breakout.
  return text.replace(/(https?:\/\/[^\s<>&"]+(?:&amp;[^\s<>&"]*)*)/g, (match) => {
    // The match is already HTML-escaped — decode for the href, keep escaped for display
    const href = match.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    // Re-encode for safe attribute value
    const safeHref = href.replace(/"/g, '%22').replace(/'/g, '%27').replace(/</g, '%3C').replace(/>/g, '%3E');
    return `<a href="${safeHref}" target="_blank" rel="noopener noreferrer">${match}</a>`;
  });
}

// Detect if text starts with RTL characters (Persian, Arabic, Hebrew, Urdu, etc.)
function isRTL(text) {
  if (!text) return false;
  // Strip HTML tags, entities, URLs, and leading whitespace/emoji
  const clean = text.replace(/<[^>]+>/g, '').replace(/&\w+;/g, '').replace(/https?:\/\/\S+/g, '').trim();
  if (!clean) return false;
  // Find the first real letter (skip emoji, numbers, punctuation, whitespace)
  const firstLetter = clean.match(/[\p{L}]/u);
  if (!firstLetter) return false;
  // RTL Unicode ranges: Arabic, Hebrew, Syriac, Thaana, NKo, etc.
  return /[\u0590-\u08FF\uFB1D-\uFDFF\uFE70-\uFEFF]/.test(firstLetter[0]);
}

function formatDuration(seconds) {
  if (!seconds || isNaN(seconds)) return '';
  const m = Math.floor(seconds / 60);
  const s = Math.floor(seconds % 60);
  return `${m}:${String(s).padStart(2, '0')}`;
}

function formatRelative(dateStr) {
  if (!dateStr) return '';
  const d    = new Date(dateStr);
  const diff = Date.now() - d;
  const mins = Math.floor(diff / 60000);
  if (mins < 1)   return 'just now';
  if (mins < 60)  return `${mins} min ago`;
  const hrs = Math.floor(mins / 60);
  if (hrs < 24) return `${hrs}h ago`;
  return d.toLocaleDateString([], {month:'short', day:'numeric'});
}

// ── Bootstrap ────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  window.app = new Kabootar();
  window.app.init();
});
