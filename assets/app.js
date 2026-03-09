/* ═══════════════════════════════════════════════════
   TeleNote — client-side application
═══════════════════════════════════════════════════ */

'use strict';

/* ─── Constants ─── */
const SETTINGS_KEY = 'telenote_workspace_settings';
const NOTE_CACHE_KEY = 'telenote_note_cache';
const FILE_CACHE_KEY = 'telenote_file_cache';

/* ─── State ─── */
let currentUser = window.TELENOTE_USER || { id: 0, first_name: 'Local', username: 'telenote' };
let noteEditingId = null;
let globalSearch = '';
let fileSort = 'newest';
let composerFiles = [];

const API_URL = window.TELENOTE_API_URL || '/api.php';
const DASHBOARD_URL = window.TELENOTE_DASHBOARD_URL || '/dashboard.php';
const HOME_URL = window.TELENOTE_HOME_URL || '/index.php';

/* ═══════════════════════════════════════════════════
   LOCAL NOTE CACHE
   Telegram getUpdates only returns unconsumed updates.
   We cache notes in localStorage so they persist across
   page loads / reloads.
═══════════════════════════════════════════════════ */

function loadNoteCache() {
    try { return JSON.parse(localStorage.getItem(NOTE_CACHE_KEY) || '{}'); }
    catch { return {}; }
}
function saveNoteCache(cache) {
    try { localStorage.setItem(NOTE_CACHE_KEY, JSON.stringify(cache)); } catch { }
}
function cacheNote(note) {
    if (!note || !note.id) return;
    const cache = loadNoteCache();
    cache[String(note.id)] = note;
    saveNoteCache(cache);
}
function uncacheNote(id) {
    const cache = loadNoteCache();
    delete cache[String(id)];
    saveNoteCache(cache);
}
function getCachedNotes() {
    return Object.values(loadNoteCache());
}

/* ═══════════════════════════════════════════════════
   LOCAL FILE CACHE
   Files sent by our bot never appear in getUpdates
   (getUpdates = incoming messages only). We cache
   uploads locally so they persist in the feed.
═══════════════════════════════════════════════════ */

function loadFileCache() {
    try { return JSON.parse(localStorage.getItem(FILE_CACHE_KEY) || '{}'); } catch { return {}; }
}
function saveFileCache(cache) {
    try { localStorage.setItem(FILE_CACHE_KEY, JSON.stringify(cache)); } catch { }
}
function cacheFile(file) {
    if (!file || !file.id) return;
    const cache = loadFileCache();
    cache[String(file.id)] = file;
    saveFileCache(cache);
}
function uncacheFile(id) {
    const cache = loadFileCache();
    delete cache[String(id)];
    saveFileCache(cache);
}
function getCachedFiles() {
    return Object.values(loadFileCache());
}

/* ═══════════════════════════════════════════════════
   SETTINGS
═══════════════════════════════════════════════════ */

function loadSettings() {
    try {
        return {
            workspaceName: 'TeleNote Workspace',
            workspaceSubtitle: 'Telegram-backed notes & files.',
            theme: 'light',
            ...JSON.parse(localStorage.getItem(SETTINGS_KEY) || '{}'),
        };
    } catch {
        return { workspaceName: 'TeleNote Workspace', workspaceSubtitle: '', theme: 'light' };
    }
}

function saveSettings(next) {
    localStorage.setItem(SETTINGS_KEY, JSON.stringify({ ...loadSettings(), ...next }));
    applySettings();
}

function applySettings() {
    const s = loadSettings();
    document.documentElement.dataset.theme = s.theme;

    const nameEl = document.getElementById('settingsWorkspaceName');
    if (nameEl) nameEl.value = s.workspaceName;
    const subEl = document.getElementById('settingsWorkspaceSubtitle');
    if (subEl) subEl.value = s.workspaceSubtitle;

    const themeBtn = document.getElementById('themeToggleButton');
    if (themeBtn) themeBtn.textContent = s.theme === 'dark' ? '☀️ Light Mode' : '🌙 Dark Mode';
}

/* ═══════════════════════════════════════════════════
   API HELPERS
═══════════════════════════════════════════════════ */

function apiUrl(action, params = {}) {
    const url = new URL(API_URL, window.location.origin);
    url.searchParams.set('action', action);
    for (const [k, v] of Object.entries(params)) {
        if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
    }
    return url.toString();
}

function dashboardUrl(page) {
    const url = new URL(DASHBOARD_URL, window.location.origin);
    url.searchParams.set('page', page);
    return url.toString();
}

async function fetchJson(url, options = {}) {
    const res = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`);
    return data;
}

function uploadWithXhr(url, formData, onProgress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.withCredentials = true;
        xhr.upload.onprogress = e => {
            if (e.lengthComputable && onProgress) onProgress((e.loaded / e.total) * 100);
        };
        xhr.onload = () => {
            let data;
            try { data = JSON.parse(xhr.responseText || '{}'); } catch { data = {}; }
            if (xhr.status >= 200 && xhr.status < 300) resolve(data);
            else reject(new Error(data.error || 'Upload failed'));
        };
        xhr.onerror = () => reject(new Error('Network error during upload'));
        xhr.send(formData);
    });
}

/* ═══════════════════════════════════════════════════
   NORMALIZERS
═══════════════════════════════════════════════════ */

function normalizeNote(raw = {}) {
    const id = Number(raw.id || raw.telegram_message_id || 0);
    return {
        ...raw,
        id,
        post_type: 'note',
        title: String(raw.title || ''),
        content: String(raw.content || ''),
        tags: parseTags(raw.tags),
        folder: String(raw.folder || ''),
        pinned: Boolean(raw.pinned),
        favorite: Boolean(raw.favorite),
        created_at: raw.created_at || Date.now(),
        updated_at: raw.updated_at || raw.created_at || Date.now(),
    };
}

function normalizeFile(raw = {}) {
    const id = Number(raw.id || raw.telegram_message_id || 0);
    return {
        ...raw,
        id,
        post_type: 'file',
        file_name: String(raw.file_name || 'file'),
        mime_type: raw.mime_type || 'application/octet-stream',
        file_size: Number(raw.file_size || 0),
        caption: String(raw.caption || ''),
        folder: String(raw.folder || ''),
        preview_text: String(raw.preview_text || ''),
        favorite: Boolean(raw.favorite),
        post_group_id: raw.post_group_id || null,
        created_at: raw.created_at || Date.now(),
        updated_at: raw.updated_at || raw.created_at || Date.now(),
    };
}

function parseTags(v) {
    return Array.isArray(v) ? v : String(v || '').split(',').map(t => t.trim()).filter(Boolean);
}

/* ═══════════════════════════════════════════════════
   UTILITIES
═══════════════════════════════════════════════════ */

function escHtml(s) {
    return String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatDate(ts) {
    return new Date(Number(ts)).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

function formatBytes(bytes) {
    const n = Number(bytes || 0);
    if (!n) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.min(Math.floor(Math.log(n) / Math.log(1024)), units.length - 1);
    return `${(n / 1024 ** i).toFixed(i ? 1 : 0)} ${units[i]}`;
}

/* Simple markdown → HTML (handles line breaks, bold, inline code) */
function renderMarkdown(md) {
    let s = escHtml(md || '');
    s = s.replace(/^### (.+)$/gm, '<h3>$1</h3>');
    s = s.replace(/^## (.+)$/gm, '<h2>$1</h2>');
    s = s.replace(/^# (.+)$/gm, '<h1>$1</h1>');
    s = s.replace(/^> (.+)$/gm, '<blockquote>$1</blockquote>');
    s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/\*(.+?)\*/g, '<em>$1</em>');
    s = s.replace(/`(.+?)`/g, '<code>$1</code>');
    s = s.replace(/\n{2,}/g, '<br><br>').replace(/\n/g, '<br>');
    return s;
}

function showToast(message, tone = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast' + (tone === 'success' ? ' success' : tone === 'error' ? ' error' : '');
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), 3000);
}

function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

function togglePostMenu(id) {
    document.querySelectorAll('.dropdown-menu.open').forEach(m => {
        if (m.id !== id) m.classList.remove('open');
    });
    document.getElementById(id)?.classList.toggle('open');
}

/* Close open dropdowns when clicking elsewhere */
document.addEventListener('click', e => {
    if (!e.target.closest('.post-menu-wrap')) {
        document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
    }
});

/* ═══════════════════════════════════════════════════
   SKELETON LOADER
═══════════════════════════════════════════════════ */

function renderSkeleton(id, count = 3) {
    const el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = Array.from({ length: count }).map(() => `
        <div class="skel-post">
            <div class="skeleton skel-av"></div>
            <div class="skel-body">
                <div class="skeleton skel-line" style="height:12px;width:40%"></div>
                <div class="skeleton skel-line" style="height:12px;width:70%;margin-top:8px"></div>
                <div class="skeleton skel-line" style="height:80px;margin-top:10px;border-radius:10px"></div>
            </div>
        </div>`
    ).join('');
}

/* ═══════════════════════════════════════════════════
   FEED DATA / FILTERING
═══════════════════════════════════════════════════ */

function getFilteredItems(notes, files) {
    let items = [
        ...notes.map(normalizeNote),
        ...files.map(normalizeFile),
    ];

    const term = globalSearch.trim().toLowerCase();
    if (term) {
        items = items.filter(item =>
            [item.title, item.content, item.file_name, item.folder, (item.tags || []).join(' ')]
                .join(' ').toLowerCase().includes(term)
        );
    }

    const page = window.TELENOTE_DASHBOARD_PAGE || 'feed';
    if (page === 'notes') items = items.filter(i => i.post_type === 'note');
    if (page === 'files') items = items.filter(i => i.post_type === 'file');
    if (page === 'favorites') items = items.filter(i => i.favorite);

    items.sort((a, b) => {
        if (page === 'files' && a.post_type === 'file' && b.post_type === 'file') {
            if (fileSort === 'oldest') return a.created_at - b.created_at;
            if (fileSort === 'size_desc') return (b.file_size || 0) - (a.file_size || 0);
            if (fileSort === 'size_asc') return (a.file_size || 0) - (b.file_size || 0);
        }
        return (b.updated_at || b.created_at) - (a.updated_at || a.created_at);
    });

    return items;
}

/* ═══════════════════════════════════════════════════
   POST RENDERERS
═══════════════════════════════════════════════════ */

function avatarChar() {
    return ((currentUser.first_name || 'T').trim().charAt(0) || 'T').toUpperCase();
}

function renderNotePost(note) {
    const titleIsDuplicate = note.content && note.title &&
        (note.content.startsWith(note.title.replace(/…$/, '')) || note.title === note.content.slice(0, 64));
    return `
    <div class="post" id="post-${note.id}">
      <div class="post-inner">
        <div class="post-header">
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar">${avatarChar()}</div>
            <div>
              <div class="post-meta">${escHtml(currentUser.first_name || 'TeleNote')}</div>
              <div class="post-time">${escHtml(formatDate(note.updated_at || note.created_at))}</div>
            </div>
          </div>
          <div class="post-menu-wrap">
            <button class="post-menu-btn" type="button" onclick="togglePostMenu('note-menu-${note.id}')">&#8942;</button>
            <div class="dropdown-menu" id="note-menu-${note.id}">
              <button class="dropdown-item" data-action="edit-note" data-id="${note.id}">Edit</button>
              <button class="dropdown-item" data-action="favorite-note" data-id="${note.id}">${note.favorite ? 'Unfavorite' : 'Favorite'}</button>
              <button class="dropdown-item danger" data-action="delete-note" data-id="${note.id}">Delete</button>
            </div>
          </div>
        </div>
        <div class="post-body">
          ${!titleIsDuplicate && note.title ? `<strong style="display:block;margin-bottom:6px">${escHtml(note.title)}</strong>` : ''}
          <div class="md-preview">${renderMarkdown(note.content)}</div>
        </div>
      </div>
      <div class="post-footer">
        <button class="post-action${note.favorite ? ' active' : ''}" data-action="favorite-note" data-id="${note.id}">
          <svg viewBox="0 0 24 24"><path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
          ${note.favorite ? 'Saved' : 'Save'}
        </button>
      </div>
    </div>`;
}

function renderFilePost(file) {
    const isImage = file.mime_type.startsWith('image/');
    const isVideo = file.mime_type.startsWith('video/');
    const ext = file.file_name.split('.').pop().toUpperCase().slice(0, 6);

    return `
    <div class="post" id="post-${file.id}">
      <div class="post-inner">
        <div class="post-header">
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar">${avatarChar()}</div>
            <div>
              <div class="post-meta">${escHtml(currentUser.first_name || 'TeleNote')}</div>
              <div class="post-time">${escHtml(formatDate(file.updated_at || file.created_at))}</div>
            </div>
          </div>
          <div class="post-menu-wrap">
            <button class="post-menu-btn" type="button" onclick="togglePostMenu('file-menu-${file.id}')">&#8942;</button>
            <div class="dropdown-menu" id="file-menu-${file.id}">
              ${isImage || isVideo ? `<button class="dropdown-item" data-action="preview-file" data-id="${file.id}">Preview</button>` : ''}
              <button class="dropdown-item" data-action="download-file" data-file-id="${escHtml(file.telegram_file_id)}" data-download-token="${escHtml(file.download_token || '')}">Download</button>
              <button class="dropdown-item" onclick="showFileDetails(${JSON.stringify(file).replace(/</g, '\\u003c')})">Details</button>
              <button class="dropdown-item" data-action="favorite-file" data-id="${file.id}">${file.favorite ? 'Unfavorite' : 'Favorite'}</button>
              <button class="dropdown-item danger" data-action="delete-file" data-id="${file.id}">Delete</button>
            </div>
          </div>
        </div>
        ${file.caption ? `<div class="post-body">${escHtml(file.caption)}</div>` : ''}
      </div>
      ${isImage
            ? `<div class="img-collage n1" id="collage-${file.id}"><div class="ci" id="ci-${file.id}" data-file-id="${file.id}"><div class="skeleton" style="width:100%;height:320px"></div></div></div>`
            : isVideo
                ? `<div class="post-inner" style="padding-top:0"><div id="file-preview-${file.id}"></div></div>`
                : `<div class="post-inner" style="padding-top:0">
                <div style="background:var(--surface2);border:1px solid var(--border);border-radius:14px;padding:14px 16px;display:flex;align-items:center;gap:12px;">
                  <div style="width:40px;height:40px;border-radius:10px;background:var(--border);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:var(--muted);flex-shrink:0">${escHtml(ext)}</div>
                  <div style="min-width:0;flex:1">
                    <div style="font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${escHtml(file.file_name)}</div>
                    <div style="font-size:11px;color:var(--muted);margin-top:2px">${escHtml(formatBytes(file.file_size))}</div>
                  </div>
                  <button class="btn btn-ghost" style="font-size:12px;padding:6px 12px;" data-action="download-file" data-file-id="${escHtml(file.telegram_file_id)}" data-download-token="${escHtml(file.download_token || '')}">↓ Download</button>
                </div>
               </div>`
        }
      <div class="post-footer">
        <button class="post-action${file.favorite ? ' active' : ''}" data-action="favorite-file" data-id="${file.id}">
          <svg viewBox="0 0 24 24"><path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
          ${file.favorite ? 'Saved' : 'Save'}
        </button>
      </div>
    </div>`;
}

function renderGroupPost(files) {
    const first = files[0];
    const n = files.length;
    const cls = n === 1 ? 'n1' : n === 2 ? 'n2' : n === 3 ? 'n3' : n === 4 ? 'n4' : 'n-many';
    const vis = n <= 5 ? files : files.slice(0, 5);
    const extra = n > 5 ? n - 5 : 0;

    const cells = vis.map((f, i) => {
        const isLast = extra > 0 && i === vis.length - 1;
        return `<div class="ci" id="ci-${f.id}" data-file-id="${f.id}">
            <div class="skeleton" style="width:100%;height:100%"></div>
            ${isLast ? `<div class="ci-more">+${extra}</div>` : ''}
        </div>`;
    }).join('');

    const menuItems = files.map(f => `
        <button class="dropdown-item" data-action="download-file" data-file-id="${escHtml(f.telegram_file_id)}" data-download-token="${escHtml(f.download_token || '')}">Download ${escHtml(f.file_name)}</button>
        <button class="dropdown-item danger" data-action="delete-file" data-id="${f.id}">Delete ${escHtml(f.file_name)}</button>
    `).join('');

    const groupId = `grp-${first.post_group_id || first.id}`;
    return `
    <div class="post" id="post-${groupId}">
      <div class="post-inner">
        <div class="post-header">
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar">${avatarChar()}</div>
            <div>
              <div class="post-meta">${escHtml(currentUser.first_name || 'TeleNote')}</div>
              <div class="post-time">${escHtml(formatDate(first.created_at))}</div>
            </div>
          </div>
          <div class="post-menu-wrap">
            <button class="post-menu-btn" type="button" onclick="togglePostMenu('${groupId}-menu')">&#8942;</button>
            <div class="dropdown-menu" id="${groupId}-menu">${menuItems}</div>
          </div>
        </div>
        ${first.caption ? `<div class="post-body">${escHtml(first.caption)}</div>` : ''}
      </div>
      <div class="img-collage ${cls}" id="collage-${groupId}">${cells}</div>
      <div class="post-footer">
        <span style="font-size:12px;color:var(--muted)">${n} photo${n > 1 ? 's' : ''}</span>
      </div>
    </div>`;
}

function showFileDetails(file) {
    document.getElementById('previewTitle').textContent = 'File Details';
    document.getElementById('previewMeta').textContent = '';
    document.getElementById('previewBody').innerHTML = `
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <tr><td style="padding:10px 0;color:var(--muted);width:100px">Name</td><td style="padding:10px 0;font-weight:600;word-break:break-all">${escHtml(file.file_name)}</td></tr>
            <tr><td style="padding:10px 0;color:var(--muted);border-top:1px solid var(--border)">Type</td><td style="padding:10px 0;border-top:1px solid var(--border)">${escHtml(file.mime_type)}</td></tr>
            <tr><td style="padding:10px 0;color:var(--muted);border-top:1px solid var(--border)">Size</td><td style="padding:10px 0;border-top:1px solid var(--border)">${escHtml(formatBytes(file.file_size))}</td></tr>
            <tr><td style="padding:10px 0;color:var(--muted);border-top:1px solid var(--border)">Uploaded</td><td style="padding:10px 0;border-top:1px solid var(--border)">${escHtml(formatDate(file.created_at))}</td></tr>
            ${file.post_group_id ? `<tr><td style="padding:10px 0;color:var(--muted);border-top:1px solid var(--border)">Album</td><td style="padding:10px 0;border-top:1px solid var(--border);font-size:11px">${escHtml(file.post_group_id)}</td></tr>` : ''}
        </table>`;
    openModal('previewModal');
}

/* ═══════════════════════════════════════════════════
   IMAGE HYDRATION
═══════════════════════════════════════════════════ */

const _fileLinkCache = new Map();
async function resolveFileUrl(fileId, token) {
    if (_fileLinkCache.has(fileId)) return _fileLinkCache.get(fileId);
    const r = await fetchJson(apiUrl('file-link', { file_id: fileId, token }));
    _fileLinkCache.set(fileId, r.url);
    return r.url;
}

async function hydratePreviews(items) {
    /* Group images by post_group_id (or solo) */
    const groups = {};
    items.filter(i => i.post_type === 'file' && i.mime_type?.startsWith('image/')).forEach(f => {
        const gid = f.post_group_id || ('solo_' + f.id);
        (groups[gid] = groups[gid] || []).push(f);
    });

    /* Flatten work queue */
    const queue = [];
    for (const [gid, files] of Object.entries(groups)) {
        const isGroup = files.length > 1;
        const colId = isGroup
            ? `collage-grp-${files[0].post_group_id || files[0].id}`
            : `collage-${files[0].id}`;
        const collageEl = document.getElementById(colId);
        if (!collageEl) continue;

        if (isGroup) {
            /* For groups we need to build/update the collage cells */
            const n = files.length;
            const cls = n === 1 ? 'n1' : n === 2 ? 'n2' : n === 3 ? 'n3' : n === 4 ? 'n4' : 'n-many';
            const vis = n <= 5 ? files : files.slice(0, 5);
            const extra = n > 5 ? n - 5 : 0;

            collageEl.className = 'img-collage ' + cls;
            collageEl.innerHTML = vis.map((f, i) => {
                const isLast = extra > 0 && i === vis.length - 1;
                return `<div class="ci" id="ci-${f.id}" data-file-id="${f.id}">
                    <div class="skeleton" style="width:100%;height:100%"></div>
                    ${isLast ? `<div class="ci-more">+${extra}</div>` : ''}
                </div>`;
            }).join('');

            vis.forEach((f, i) => queue.push({ f, i, extra, vis }));
        } else {
            /* Solo image — renderFilePost already put the correct ci div there */
            const file = files[0];
            queue.push({ f: file, i: 0, extra: 0, vis: [file] });
        }
    }

    /* Load images sequentially to respect Telegram rate limits */
    for (const { f, i, extra, vis } of queue) {
        const cell = document.getElementById('ci-' + f.id);
        if (!cell) continue;
        try {
            const url = await resolveFileUrl(f.telegram_file_id, f.download_token);
            const isLast = extra > 0 && i === vis.length - 1;
            cell.innerHTML = `<img src="${escHtml(url)}" alt="${escHtml(f.file_name)}" loading="lazy" data-action="preview-file" data-id="${f.id}">
                ${isLast ? `<div class="ci-more" data-action="preview-file" data-id="${f.id}">+${extra}</div>` : ''}`;
        } catch {
            cell.innerHTML = `<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--muted);font-size:11px;gap:4px;padding:8px;text-align:center">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <span>${escHtml(f.file_name)}</span>
            </div>`;
        }
        await new Promise(r => setTimeout(r, 200)); // Rate limit guard
    }

    /* Videos */
    for (const file of items.filter(i => i.post_type === 'file' && i.mime_type?.startsWith('video/'))) {
        const container = document.getElementById('file-preview-' + file.id);
        if (!container) continue;
        try {
            const r = await fetchJson(apiUrl('file-link', { file_id: file.telegram_file_id, token: file.download_token }));
            container.innerHTML = `<video controls style="width:100%;border-radius:12px;max-height:320px;background:#000"><source src="${escHtml(r.url)}"></video>`;
        } catch { }
    }
}

/* ═══════════════════════════════════════════════════
   FEED REFRESH
═══════════════════════════════════════════════════ */

async function refreshFeed() {
    let notesApi = [];
    let filesApi = [];

    try {
        const data = await fetchJson(apiUrl('sync-data'));
        notesApi = data.notes || [];
        filesApi = data.files || [];
    } catch (e) {
        console.warn('sync-data failed:', e.message);
    }

    /* Merge API notes with localStorage cache */
    const apiNoteIds = new Set(notesApi.map(n => String(n.id || n.telegram_message_id)));
    getCachedNotes().forEach(cn => { if (!apiNoteIds.has(String(cn.id))) notesApi.push(cn); });
    notesApi.forEach(n => cacheNote(normalizeNote(n)));

    /* Merge API files with localStorage cache
       (files uploaded by us are NEVER in getUpdates — bot sent them, not received) */
    const apiFileIds = new Set(filesApi.map(f => String(f.id || f.telegram_message_id)));
    getCachedFiles().forEach(cf => { if (!apiFileIds.has(String(cf.id))) filesApi.push(cf); });
    filesApi.forEach(f => cacheFile(normalizeFile(f)));

    const items = getFilteredItems(notesApi, filesApi);
    const feedCount = document.getElementById('feedCount');

    if (feedCount) {
        const page = window.TELENOTE_DASHBOARD_PAGE || 'feed';
        const noun = page === 'notes' ? 'note' : page === 'files' ? 'file' : page === 'favorites' ? 'favorite' : 'post';
        feedCount.textContent = `${items.length} ${noun}${items.length === 1 ? '' : 's'}`;
    }

    const emptyHtml = `
        <div class="empty-state">
            <svg viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <h3>Nothing here yet</h3>
            <p>Create a note or upload a file to get started.</p>
        </div>`;

    /* Render posts, collapsing file albums into single cards */
    let postsHtml = '';
    const page = window.TELENOTE_DASHBOARD_PAGE || 'feed';

    if (page === 'files') {
        const tableRows = items.map(item => {
            const isImage = item.mime_type.startsWith('image/');
            const isVideo = item.mime_type.startsWith('video/');
            const ext = item.file_name.split('.').pop().toUpperCase().slice(0, 6);

            const actionMenu = `
                <div class="post-menu-wrap" style="display:inline-block">
                    <button class="post-menu-btn" type="button" onclick="togglePostMenu('file-table-menu-${item.id}')">&#8942;</button>
                    <div class="dropdown-menu" id="file-table-menu-${item.id}" style="right:0">
                        ${isImage || isVideo ? `<button class="dropdown-item" data-action="preview-file" data-id="${item.id}">Preview</button>` : ''}
                        <button class="dropdown-item" data-action="download-file" data-file-id="${escHtml(item.telegram_file_id)}" data-download-token="${escHtml(item.download_token || '')}">Download</button>
                        <button class="dropdown-item" onclick='showFileDetails(${JSON.stringify(item).replace(/'/g, "&#39;").replace(/</g, "\\u003c")})'>Details</button>
                        <button class="dropdown-item" data-action="favorite-file" data-id="${item.id}">${item.favorite ? 'Unfavorite' : 'Favorite'}</button>
                        <button class="dropdown-item danger" data-action="delete-file" data-id="${item.id}">Delete</button>
                    </div>
                </div>`;

            return `
            <tr style="border-bottom:1px solid var(--border);transition:background .15s" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='transparent'">
                <td style="padding:12px 16px;display:flex;align-items:center;gap:10px">
                    <div style="width:36px;height:36px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:var(--muted);flex-shrink:0">${escHtml(ext)}</div>
                    <div style="min-width:0">
                        <div style="font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px" title="${escHtml(item.file_name)}">${escHtml(item.file_name)}</div>
                        ${item.caption ? `<div style="font-size:11px;color:var(--muted);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px">${escHtml(item.caption)}</div>` : ''}
                    </div>
                </td>
                <td style="padding:12px 16px;color:var(--muted);white-space:nowrap;font-size:13px">${escHtml(item.mime_type.split('/')[0])}</td>
                <td style="padding:12px 16px;color:var(--muted);white-space:nowrap;font-size:13px">${escHtml(formatBytes(item.file_size))}</td>
                <td style="padding:12px 16px;color:var(--muted);white-space:nowrap;font-size:13px">${escHtml(formatDate(item.created_at))}</td>
                <td style="padding:12px 16px;text-align:right">
                    ${actionMenu}
                </td>
            </tr>`;
        }).join('');

        postsHtml = `
        <div class="card" style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:14px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface2);color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:0.04em;">
                        <th style="padding:12px 16px;font-weight:600">Name</th>
                        <th style="padding:12px 16px;font-weight:600">Type</th>
                        <th style="padding:12px 16px;font-weight:600">Size</th>
                        <th style="padding:12px 16px;font-weight:600">Date</th>
                        <th style="padding:12px 16px;font-weight:600;text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    ${tableRows}
                </tbody>
            </table>
        </div>`;
    } else {
        const rendered = new Set();
        postsHtml = items.map(item => {
            if (item.post_type === 'note') return renderNotePost(item);
            const gid = item.post_group_id;
            if (gid && !rendered.has(gid)) {
                rendered.add(gid);
                return renderGroupPost(items.filter(i => i.post_type === 'file' && i.post_group_id === gid));
            }
            if (gid && rendered.has(gid)) return '';
            return renderFilePost(item);
        }).join('');
    }

    const content = items.length ? postsHtml : emptyHtml;
    document.getElementById('feedList')?.innerHTML !== undefined && (document.getElementById('feedList').innerHTML = content);
    document.getElementById('notesLibrary') && (document.getElementById('notesLibrary').innerHTML = content);
    document.getElementById('filesLibrary') && (document.getElementById('filesLibrary').innerHTML = content);
    document.getElementById('favoritesList') && (document.getElementById('favoritesList').innerHTML = content);

    await hydratePreviews(items);
}

/* ═══════════════════════════════════════════════════
   FILE PREVIEW MODAL
═══════════════════════════════════════════════════ */

async function openFilePreview(file) {
    openModal('previewModal');
    document.getElementById('previewTitle').textContent = file.file_name;
    document.getElementById('previewMeta').textContent = `${file.mime_type} • ${formatBytes(file.file_size)}`;
    const body = document.getElementById('previewBody');
    body.innerHTML = '<div class="skeleton" style="height:260px;border-radius:14px;"></div>';
    try {
        const url = await resolveFileUrl(file.telegram_file_id, file.download_token);
        if (file.mime_type.startsWith('image/')) {
            body.innerHTML = `<img src="${escHtml(url)}" alt="${escHtml(file.file_name)}" style="max-width:100%;max-height:70vh;border-radius:14px;display:block;margin:0 auto;">`;
        } else if (file.mime_type.startsWith('video/')) {
            body.innerHTML = `<video controls style="width:100%;max-height:70vh;border-radius:14px;background:#000"><source src="${escHtml(url)}"></video>`;
        } else {
            body.innerHTML = `<div style="text-align:center;padding:24px"><a href="${escHtml(url)}" target="_blank" rel="noopener" class="btn btn-green">Open File ↗</a></div>`;
        }
    } catch (err) {
        body.innerHTML = `<p style="color:#ef4444;font-size:13px;padding:12px">${escHtml(err.message)}</p>`;
    }
}

/* ═══════════════════════════════════════════════════
   COMPOSER / FILE UPLOAD
═══════════════════════════════════════════════════ */

function setComposerFiles(fileList) {
    composerFiles = Array.from(fileList || []).map(f => ({
        file: f,
        previewUrl: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
    }));
}

function clearComposerFiles() {
    composerFiles.forEach(c => c.previewUrl && URL.revokeObjectURL(c.previewUrl));
    composerFiles = [];
}

/* ─── Open Upload Modal after file selection ─── */
function openUploadModal(files) {
    composerFiles = Array.from(files).map(f => ({
        file: f,
        previewUrl: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
    }));

    /* Update modal title */
    const n = composerFiles.length;
    const titleEl = document.getElementById('uploadModalTitle');
    if (titleEl) titleEl.textContent = n === 1 ? 'Upload file' : `Upload ${n} files`;

    /* Build thumbnail grid */
    const grid = document.getElementById('uploadPreviewGrid');
    if (grid) {
        grid.innerHTML = composerFiles.map((c, i) => {
            if (c.previewUrl) {
                return `<div style="position:relative;aspect-ratio:1;border-radius:10px;overflow:hidden;background:var(--surface2);border:1px solid var(--border);">
                    <img src="${escHtml(c.previewUrl)}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
                </div>`;
            }
            const ext = c.file.name.split('.').pop().toUpperCase().slice(0, 6);
            return `<div style="aspect-ratio:1;border-radius:10px;background:var(--surface2);border:1px solid var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:8px;">
                <div style="font-size:11px;font-weight:700;color:var(--muted);">${escHtml(ext)}</div>
                <div style="font-size:10px;color:var(--muted);text-align:center;word-break:break-all;line-height:1.3;overflow:hidden;max-height:32px;">${escHtml(c.file.name)}</div>
            </div>`;
        }).join('');
    }

    /* Reset state */
    const captionEl = document.getElementById('uploadCaption');
    if (captionEl) captionEl.value = '';
    const statusEl = document.getElementById('uploadModalStatus');
    if (statusEl) statusEl.textContent = '';
    const progWrap = document.getElementById('uploadModalProgressWrap');
    if (progWrap) progWrap.style.display = 'none';
    const progBar = document.getElementById('uploadModalProgressBar');
    if (progBar) progBar.style.width = '0%';
    const submitBtn = document.getElementById('uploadModalSubmitButton');
    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Upload'; }

    openModal('uploadModal');
    setTimeout(() => captionEl?.focus(), 80);
}

function closeUploadModal() {
    /* Revoke any blob URLs */
    composerFiles.forEach(c => c.previewUrl && URL.revokeObjectURL(c.previewUrl));
    composerFiles = [];
    closeModal('uploadModal');
    /* Reset file input so same file can be picked again */
    const fi = document.getElementById('composerFileInput');
    if (fi) fi.value = '';
}

async function doFileUpload() {
    if (!composerFiles.length) return;

    const caption = (document.getElementById('uploadCaption')?.value || '').trim();
    const statusEl = document.getElementById('uploadModalStatus');
    const progWrap = document.getElementById('uploadModalProgressWrap');
    const progBar = document.getElementById('uploadModalProgressBar');
    const submitBtn = document.getElementById('uploadModalSubmitButton');
    const setStatus = msg => { if (statusEl) statusEl.textContent = msg; };

    if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Uploading…'; }
    if (progWrap) progWrap.style.display = 'block';

    try {
        const allImages = composerFiles.every(c => c.file.type.startsWith('image/'));

        if (composerFiles.length > 1 && allImages) {
            /* Album upload — cache each item returned */
            const fd = new FormData();
            composerFiles.forEach(c => fd.append('files[]', c.file));
            if (caption) fd.append('caption', caption);
            const result = await uploadWithXhr(apiUrl('file-upload-group'), fd, pct => {
                if (progBar) progBar.style.width = pct.toFixed(0) + '%';
            });
            (result.items || []).forEach(f => cacheFile(normalizeFile(f)));
            showToast(`${composerFiles.length} photos uploaded.`, 'success');
        } else {
            /* Sequential single uploads — cache each returned file object */
            for (let i = 0; i < composerFiles.length; i++) {
                const fd = new FormData();
                fd.append('file', composerFiles[i].file);
                if (caption) fd.append('caption', caption);
                const result = await uploadWithXhr(apiUrl('file-upload'), fd, pct => {
                    if (progBar) progBar.style.width = ((i + pct / 100) / composerFiles.length * 100).toFixed(0) + '%';
                });
                if (result?.id) cacheFile(normalizeFile(result));
            }
            showToast(`${composerFiles.length} file${composerFiles.length > 1 ? 's' : ''} uploaded.`, 'success');
        }

        closeUploadModal();
        await refreshFeed();
    } catch (err) {
        setStatus('⚠ ' + err.message);
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Retry'; }
    }
}

function resetComposer() {
    clearComposerFiles();
    const ids = ['rteEditor', 'noteTitle', 'noteTags', 'noteFolder', 'composerStatus'];
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') el.value = '';
        else el.innerHTML = '';
    });
    const fav = document.getElementById('noteFavorite');
    if (fav) fav.checked = false;
    const fileInput = document.getElementById('composerFileInput');
    if (fileInput) fileInput.value = '';
    const progWrap = document.getElementById('uploadProgressWrap');
    if (progWrap) progWrap.style.display = 'none';
    const progBar = document.getElementById('uploadProgressBar');
    if (progBar) progBar.style.width = '0%';
}

/* ═══════════════════════════════════════════════════
   NOTE EDITOR MODAL
═══════════════════════════════════════════════════ */

function openNoteEditor(editNote = null) {
    noteEditingId = editNote ? editNote.id : null;
    document.getElementById('noteEditorTitle').textContent = editNote ? 'Edit note' : 'New note';
    document.getElementById('noteTitle').value = editNote?.title || '';
    document.getElementById('noteTags').value = (editNote?.tags || []).join(', ');
    document.getElementById('noteFolder').value = editNote?.folder || '';
    document.getElementById('noteFavorite').checked = editNote?.favorite || false;
    document.getElementById('noteStatus').textContent = '';

    const editor = document.getElementById('rteEditor');
    if (editor) {
        editor.innerHTML = editNote?.content ? renderMarkdown(editNote.content) : '';
    }

    const previewBox = document.getElementById('rtePreviewBox');
    if (previewBox) previewBox.style.display = 'none';
    document.getElementById('rtePreviewToggle')?.classList.remove('active');

    openModal('noteEditorModal');
    setTimeout(() => editor?.focus(), 80);
}

window.openNoteEditorModal = openNoteEditor; // legacy alias

/* ═══════════════════════════════════════════════════
   RTE TOOLBAR
═══════════════════════════════════════════════════ */

function rteExec(cmd) {
    const editor = document.getElementById('rteEditor');
    if (!editor) return;
    editor.focus();
    switch (cmd) {
        case 'bold': document.execCommand('bold', false); break;
        case 'italic': document.execCommand('italic', false); break;
        case 'underline': document.execCommand('underline', false); break;
        case 'ul': document.execCommand('insertUnorderedList', false); break;
        case 'ol': document.execCommand('insertOrderedList', false); break;
        case 'h1': case 'h2': case 'h3':
            document.execCommand('formatBlock', false, cmd); break;
        case 'blockquote':
            document.execCommand('formatBlock', false, 'blockquote'); break;
        case 'code': {
            const sel = window.getSelection();
            const txt = sel?.toString();
            if (txt) {
                const code = document.createElement('code');
                code.textContent = txt;
                const range = sel.getRangeAt(0);
                range.deleteContents();
                range.insertNode(code);
            }
            break;
        }
        case 'hr':
            document.execCommand('insertHorizontalRule', false); break;
    }
}

/* ═══════════════════════════════════════════════════
   DEBOUNCE
═══════════════════════════════════════════════════ */

function debounce(fn, ms) {
    let timer;
    return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), ms); };
}

/* ═══════════════════════════════════════════════════
   MAIN DASHBOARD INIT
═══════════════════════════════════════════════════ */

async function initDashboard() {
    applySettings();

    /* Show skeletons immediately */
    ['feedList', 'notesLibrary', 'filesLibrary', 'favoritesList'].forEach(id => renderSkeleton(id, 3));

    /* Set avatar */
    const char = avatarChar();
    document.querySelectorAll('.avatar').forEach(el => {
        if (!el.querySelector('img')) el.textContent = char;
    });
    document.getElementById('composerAvatar') && (document.getElementById('composerAvatar').textContent = char);

    /* Auth session */
    try {
        const session = await fetchJson(apiUrl('auth-session'));
        if (session.user) {
            currentUser = session.user;
            document.getElementById('userBadgeLabel') && (document.getElementById('userBadgeLabel').textContent = currentUser.first_name || 'Workspace');
        }
    } catch { }

    /* Load feed */
    await refreshFeed();

    /* ── Event listeners ── */

    /* Search with debounce */
    const debouncedRefresh = debounce(refreshFeed, 350);
    document.getElementById('globalSearch')?.addEventListener('input', e => {
        globalSearch = e.target.value;
        debouncedRefresh();
    });

    /* File sort */
    const sortSel = document.getElementById('fileSortSelect');
    if (sortSel) {
        sortSel.value = fileSort;
        sortSel.addEventListener('change', e => { fileSort = e.target.value; refreshFeed(); });
    }

    /* New note buttons */
    document.getElementById('headerNewNoteButton')?.addEventListener('click', () => openNoteEditor());
    document.getElementById('openNoteModal')?.addEventListener('click', () => openNoteEditor());

    /* Upload buttons — open file picker → then show Upload Modal */
    const fileInput = document.getElementById('composerFileInput');
    const pickFiles = (accept) => {
        if (!fileInput) return;
        fileInput.accept = accept;
        fileInput.click();
    };
    document.getElementById('attachImageButton')?.addEventListener('click', () => pickFiles('image/*'));
    document.getElementById('attachVideoButton')?.addEventListener('click', () => pickFiles('video/*'));
    document.getElementById('attachFileButton')?.addEventListener('click', () => pickFiles('*/*'));
    document.getElementById('headerUploadFileButton')?.addEventListener('click', () => pickFiles('*/*'));

    fileInput?.addEventListener('change', () => {
        if (!fileInput.files.length) return;
        openUploadModal(fileInput.files);
    });

    /* Upload modal wiring */
    document.getElementById('uploadModalSubmitButton')?.addEventListener('click', doFileUpload);
    document.getElementById('uploadModalCancelButton')?.addEventListener('click', closeUploadModal);
    document.getElementById('closeUploadModalButton')?.addEventListener('click', closeUploadModal);
    /* Submit on Enter in caption field */
    document.getElementById('uploadCaption')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); doFileUpload(); }
    });

    /* Note editor close buttons */
    document.getElementById('closeNoteEditorButton')?.addEventListener('click', () => closeModal('noteEditorModal'));
    document.getElementById('closeNoteEditorButton2')?.addEventListener('click', () => closeModal('noteEditorModal'));
    document.getElementById('closePreviewButton')?.addEventListener('click', () => closeModal('previewModal'));

    /* Close modals on backdrop click */
    document.querySelectorAll('.overlay').forEach(el => {
        el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
    });

    /* RTE toolbar */
    document.getElementById('rteToolbar')?.addEventListener('click', e => {
        const btn = e.target.closest('[data-cmd]');
        if (btn) { e.preventDefault(); rteExec(btn.dataset.cmd); }
    });

    /* RTE preview toggle */
    document.getElementById('rtePreviewToggle')?.addEventListener('click', () => {
        const box = document.getElementById('rtePreviewBox');
        const btn = document.getElementById('rtePreviewToggle');
        const vis = box?.style.display !== 'none';
        if (box) box.style.display = vis ? 'none' : 'block';
        btn?.classList.toggle('active', !vis);
        if (!vis) {
            const editor = document.getElementById('rteEditor');
            const preview = document.getElementById('rtePreviewContent');
            if (editor && preview) preview.innerHTML = editor.innerHTML;
        }
    });

    /* Note form submit */
    document.getElementById('noteEditorForm')?.addEventListener('submit', async e => {
        e.preventDefault();

        const editor = document.getElementById('rteEditor');
        const rawHtml = editor?.innerHTML || '';
        const tmp = Object.assign(document.createElement('div'), { innerHTML: rawHtml });
        tmp.querySelectorAll('br').forEach(br => br.replaceWith('\n'));
        tmp.querySelectorAll('p,div,h1,h2,h3,li,blockquote').forEach(el => el.insertAdjacentText('afterend', '\n'));
        const plainText = (tmp.textContent || '').replace(/\n{3,}/g, '\n\n').trim();

        const title = document.getElementById('noteTitle')?.value.trim() || '';
        const tags = parseTags(document.getElementById('noteTags')?.value || '');
        const folder = document.getElementById('noteFolder')?.value.trim() || '';
        const fav = document.getElementById('noteFavorite')?.checked || false;

        if (!title && !plainText) {
            document.getElementById('noteStatus').textContent = 'Write something first.';
            return;
        }

        const payload = {
            title: title || plainText.slice(0, 64),
            content: plainText,
            tags,
            folder,
            favorite: fav,
        };

        const statusEl = document.getElementById('noteStatus');
        statusEl.textContent = 'Saving…';

        try {
            let note;
            if (noteEditingId) {
                note = await fetchJson(apiUrl('note-update'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ...payload, telegram_message_id: noteEditingId }),
                });
                /* Update cache */
                const cached = loadNoteCache()[String(noteEditingId)] || {};
                cacheNote(normalizeNote({ ...cached, ...note, ...payload, id: noteEditingId }));
            } else {
                note = await fetchJson(apiUrl('note-create'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                if (note?.id) cacheNote(normalizeNote({ ...note, ...payload }));
            }
            closeModal('noteEditorModal');
            resetComposer();
            await refreshFeed();
            showToast('Note saved.', 'success');
        } catch (err) {
            statusEl.textContent = err.message;
            showToast(err.message, 'error');
        }
    });

    /* Theme toggle */
    document.getElementById('themeToggleButton')?.addEventListener('click', () => {
        const cur = loadSettings().theme;
        saveSettings({ theme: cur === 'dark' ? 'light' : 'dark' });
        document.getElementById('userMenu')?.classList.remove('open');
    });
    document.getElementById('themeLightBtn')?.addEventListener('click', () => saveSettings({ theme: 'light' }));
    document.getElementById('themeDarkBtn')?.addEventListener('click', () => saveSettings({ theme: 'dark' }));

    /* Settings save */
    document.getElementById('saveSettingsButton')?.addEventListener('click', () => {
        saveSettings({
            workspaceName: document.getElementById('settingsWorkspaceName')?.value.trim() || 'TeleNote Workspace',
            workspaceSubtitle: document.getElementById('settingsWorkspaceSubtitle')?.value.trim() || '',
        });
        showToast('Settings saved.', 'success');
    });

    /* Sidebar */
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('mobileBackdrop');
    document.getElementById('openSidebar')?.addEventListener('click', () => { sidebar?.classList.add('open'); backdrop?.classList.add('open'); });
    backdrop?.addEventListener('click', () => { sidebar?.classList.remove('open'); backdrop.classList.remove('open'); });

    /* User menu */
    const userMenu = document.getElementById('userMenu');
    document.getElementById('userBadge')?.addEventListener('click', e => {
        e.stopPropagation();
        userMenu?.classList.toggle('open');
    });
    document.addEventListener('click', e => {
        if (!e.target.closest('#userBadge') && !e.target.closest('#userMenu')) {
            userMenu?.classList.remove('open');
        }
    });

    /* Logout */
    document.getElementById('logoutButton')?.addEventListener('click', () => {
        userMenu?.classList.remove('open');
        doLogout(false);
    });
    document.getElementById('removeConfigButton')?.addEventListener('click', () => {
        userMenu?.classList.remove('open');
        if (confirm('This will remove your bot config and log you out. Are you sure?')) doLogout(true);
    });

    /* Delegated clicks on dynamic post content */
    document.addEventListener('click', async ev => {
        /* Image cell click → preview */
        const ci = ev.target.closest('.ci[data-file-id], img[data-action="preview-file"], div[data-action="preview-file"]');
        if (ci) {
            const id = Number(ci.dataset.fileId || ci.dataset.id);
            if (id) {
                try {
                    const data = await fetchJson(apiUrl('sync-data'));
                    const file = normalizeFile((data.files || []).find(f => Number(f.id) === id));
                    if (file.id) { await openFilePreview(file); return; }
                } catch { }
            }
        }

        const btn = ev.target.closest('button[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;

        if (action === 'download-file') {
            window.location.href = apiUrl('file-download', { file_id: btn.dataset.fileId, token: btn.dataset.downloadToken });
            return;
        }

        if (action.includes('note')) {
            const id = Number(btn.dataset.id);
            /* Pull note from cache first, fall back to API */
            let note = normalizeNote(getCachedNotes().find(n => Number(n.id) === id));
            if (!note.id) {
                try {
                    const data = await fetchJson(apiUrl('sync-data'));
                    note = normalizeNote((data.notes || []).find(n => Number(n.id) === id));
                } catch { }
            }

            if (action === 'edit-note') {
                if (!note.id) { showToast('Note not found', 'error'); return; }
                openNoteEditor(note);
            }

            if (action === 'favorite-note') {
                const updated = { ...note, favorite: !note.favorite, updated_at: Date.now() };
                cacheNote(updated);
                try {
                    await fetchJson(apiUrl('note-update'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ telegram_message_id: id, favorite: updated.favorite }),
                    });
                } catch { }
                await refreshFeed();
            }

            if (action === 'delete-note') {
                if (!confirm('Delete this note? This cannot be undone.')) return;
                try {
                    await fetchJson(apiUrl('note-delete'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ telegram_message_id: id }),
                    });
                } catch { }
                uncacheNote(id);
                await refreshFeed();
                showToast('Note deleted.', 'success');
            }
            return;
        }

        if (action.includes('file')) {
            const id = Number(btn.dataset.id);

            /* Look up from localStorage cache first — sync-data doesn't return
               files the bot sent itself (only incoming getUpdates events) */
            let file = normalizeFile(getCachedFiles().find(f => Number(f.id) === id));
            if (!file.id) {
                try {
                    const data = await fetchJson(apiUrl('sync-data'));
                    file = normalizeFile((data.files || []).find(f => Number(f.id) === id));
                } catch { }
            }

            if (action === 'preview-file' && file?.id) {
                await openFilePreview(file);
            }
            if (action === 'favorite-file' && file?.id) {
                file.favorite = !file.favorite;
                cacheFile(file); /* Update cache immediately */
                try {
                    await fetchJson(apiUrl('file-update'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ telegram_message_id: id, favorite: file.favorite }),
                    });
                } catch { }
                await refreshFeed();
            }
            if (action === 'delete-file') {
                if (!confirm('Delete this file? This cannot be undone.')) return;
                uncacheFile(id); /* Remove from cache immediately */
                try {
                    await fetchJson(apiUrl('file-delete'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ telegram_message_id: id }),
                    });
                } catch { }
                await refreshFeed();
                showToast('File deleted.', 'success');
            }
        }
    });
}

/* ═══════════════════════════════════════════════════
   LOGOUT
═══════════════════════════════════════════════════ */

async function doLogout(clearConfig = false) {
    try {
        const res = await fetch(apiUrl('auth-logout'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ clear_config: clearConfig }),
        });
        const data = await res.json().catch(() => ({}));
        if (data.clearCache) {
            Object.keys(localStorage)
                .filter(k => k.startsWith('telenote') || k.startsWith('tn_'))
                .forEach(k => localStorage.removeItem(k));
        }
    } catch { }
    window.location.href = HOME_URL;
}

/* ═══════════════════════════════════════════════════
   BOOTSTRAP
═══════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {
    applySettings();
    if (window.TELENOTE_PAGE === 'dashboard') {
        initDashboard().catch(err => showToast(err.message, 'error'));
    }
});
