document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('.theme-toggle');
  button?.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem('neka-theme', next); } catch (e) {}
  });
  document.querySelectorAll('[data-confirm]').forEach((el) => el.addEventListener('click', (event) => {
    if (!window.confirm(el.dataset.confirm)) event.preventDefault();
  }));

  const editor = document.querySelector('#post-body');
  const preview = document.querySelector('#post-preview');
  let savedStart = 0;
  let savedEnd = 0;
  const rememberSelection = () => {
    if (editor) { savedStart = editor.selectionStart; savedEnd = editor.selectionEnd; }
  };
  editor?.addEventListener('select', rememberSelection);
  editor?.addEventListener('keyup', rememberSelection);
  editor?.addEventListener('mouseup', rememberSelection);
  const refreshPreview = () => {
    if (!editor || !preview) return;
    let html = editor.value.replace(/[&<>"']/g, (char) => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[char]));
    html = html.replace(/\[align=(left|center|right)\]([\s\S]*?)\[\/align\]/gi, '<div class="rich-align align-$1">$2</div>');
    html = html.replace(/\[color=(#[a-f0-9]{6})\]([\s\S]*?)\[\/color\]/gi, '<span style="color:$1">$2</span>');
    html = html.replace(/\[size=(12|14|16|18|20|24|28|32|36|40)\]([\s\S]*?)\[\/size\]/gi, '<span style="font-size:$1px">$2</span>');
    html = html.replace(/\[font=(sans|serif|slab|rounded|modern|book|hand|code|elegant)\]([\s\S]*?)\[\/font\]/gi, '<span class="rich-font-$1">$2</span>');
    html = html.replace(/\[b\]([\s\S]*?)\[\/b\]/gi, '<strong>$1</strong>').replace(/\[i\]([\s\S]*?)\[\/i\]/gi, '<em>$1</em>').replace(/\[u\]([\s\S]*?)\[\/u\]/gi, '<u>$1</u>');
    preview.innerHTML = html.replace(/\n/g, '<br>') || '<span class="muted">Biçimlendirilmiş metnin burada görünecek.</span>';
  };
  editor?.addEventListener('input', refreshPreview);
  refreshPreview();
  const wrapSelection = (open, close) => {
    if (!editor) return;
    const focused = document.activeElement === editor;
    const start = focused ? editor.selectionStart : savedStart;
    const end = focused ? editor.selectionEnd : savedEnd;
    const selected = editor.value.slice(start, end);
    const replacement = `${open}${selected}${close}`;
    editor.setRangeText(replacement, start, end, selected ? 'select' : 'end');
    if (!selected) {
      editor.setSelectionRange(start + open.length, start + open.length);
    }
    rememberSelection();
    editor.focus();
    refreshPreview();
  };

  document.querySelectorAll('[data-wrap]').forEach((button) => {
    button.addEventListener('mousedown', (event) => event.preventDefault());
    button.addEventListener('click', () => wrapSelection(button.dataset.wrap, button.dataset.close));
  });
  document.querySelector('[data-color-apply]')?.addEventListener('mousedown', (event) => event.preventDefault());
  document.querySelector('[data-color-apply]')?.addEventListener('click', () => {
    const color = document.querySelector('#text-color')?.value || '#725cf0';
    wrapSelection(`[color=${color}]`, '[/color]');
  });
  document.querySelector('[data-size-apply]')?.addEventListener('mousedown', (event) => event.preventDefault());
  document.querySelector('[data-size-apply]')?.addEventListener('click', () => {
    const size = document.querySelector('#font-size')?.value || '16';
    wrapSelection(`[size=${size}]`, '[/size]');
  });
  document.querySelector('[data-font-apply]')?.addEventListener('mousedown', (event) => event.preventDefault());
  document.querySelector('[data-font-apply]')?.addEventListener('click', () => {
    const font = document.querySelector('#font-family')?.value || 'sans';
    wrapSelection(`[font=${font}]`, '[/font]');
  });

  const accountMenu = document.querySelector('.account-menu');
  const accountToggle = document.querySelector('.account-menu-toggle');
  accountToggle?.addEventListener('click', () => {
    const open = accountMenu?.classList.toggle('open') || false;
    accountToggle.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', (event) => {
    if (accountMenu && !accountMenu.contains(event.target)) {
      accountMenu.classList.remove('open');
      accountToggle?.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && accountMenu) {
      accountMenu.classList.remove('open');
      accountToggle?.setAttribute('aria-expanded', 'false');
      accountToggle?.focus();
    }
  });

  if (document.body.dataset.presenceEnabled === '1' && document.body.dataset.presenceMode !== 'offline') {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const heartbeat = () => {
      if (document.visibilityState !== 'visible') return;
      fetch('presence.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: new URLSearchParams({ csrf, action: 'heartbeat' }),
        keepalive: true
      }).catch(() => {});
    };
    heartbeat();
    window.setInterval(heartbeat, 60000);
    document.addEventListener('visibilitychange', heartbeat);
  }
});
