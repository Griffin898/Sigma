/* KnowledgeFeed – script.js */
'use strict';

// ── State ──────────────────────────────────────────
const state = {
    offset: 0,
    limit: 10,
    category: 'all',
    loading: false,
    noMore: false,
};

// ── DOM helpers ────────────────────────────────────
const $ = id => document.getElementById(id);
const el = (tag, attrs = {}, children = []) => {
    const e = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
        if (k === 'class') e.className = v;
        else if (k === 'html') e.innerHTML = v;
        else if (k.startsWith('on')) e.addEventListener(k.slice(2), v);
        else e.setAttribute(k, v);
    });
    children.forEach(c => typeof c === 'string' ? e.append(c) : e.appendChild(c));
    return e;
};

// ── Theme ──────────────────────────────────────────
function initTheme() {
    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = saved === 'dark' || (!saved && prefersDark);
    if (isDark) document.body.classList.add('dark');
    updateThemeBtn(isDark);
}
function toggleTheme() {
    const isDark = document.body.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    updateThemeBtn(isDark);
}
function updateThemeBtn(isDark) {
    const btn = $('themeToggle');
    if (btn) btn.textContent = isDark ? '☀️' : '🌙';
}

// ── API ────────────────────────────────────────────
async function api(path, options = {}) {
    const defaults = {
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': APP.csrf,
        }
    };
    const res = await fetch(`api.php?path=${path}`, { ...defaults, ...options,
        headers: { ...defaults.headers, ...(options.headers || {}) }
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Błąd serwera');
    return data;
}

async function apiPost(path, body) {
    return api(path, {
        method: 'POST',
        body: JSON.stringify(body),
    });
}

// ── Feed ───────────────────────────────────────────
async function loadPosts(reset = false) {
    if (state.loading || state.noMore) return;
    state.loading = true;

    const spinner = $('loadingSpinner');
    const noMore  = $('noMorePosts');
    if (spinner) spinner.style.display = 'flex';

    try {
        const data = await api(`posts?offset=${state.offset}&limit=${state.limit}&category=${state.category}`);
        const posts = data.posts || [];

        if (reset) $('postsFeed').innerHTML = '';

        if (posts.length === 0) {
            state.noMore = true;
            if (noMore) noMore.style.display = 'block';
        } else {
            posts.forEach(p => $('postsFeed').appendChild(buildPostCard(p)));
            state.offset = data.offset;
            if (posts.length < state.limit) {
                state.noMore = true;
                if (noMore) noMore.style.display = 'block';
            }
        }
    } catch (err) {
        console.error('Feed error:', err);
    } finally {
        state.loading = false;
        if (spinner) spinner.style.display = 'none';
    }
}

function resetFeed() {
    state.offset = 0;
    state.noMore = false;
    $('noMorePosts').style.display = 'none';
    loadPosts(true);
}

// ── Post Card ──────────────────────────────────────
function buildPostCard(post) {
    const card = el('div', { class: 'post-card' });

    // Author row
    const author = el('div', { class: 'card-author' });
    author.appendChild(el('img', { class: 'card-avatar', src: post.author_avatar_url, alt: post.author_username }));
    const authorInfo = el('div');
    const nameBtn = el('button', { class: 'card-author-name btn btn-ghost', style: 'padding:.1rem .3rem;border-radius:6px;font-size:.9rem;' });
    nameBtn.textContent = post.author_username;
    nameBtn.addEventListener('click', e => { e.stopPropagation(); showProfile(post.author_username); });
    authorInfo.appendChild(nameBtn);
    authorInfo.appendChild(el('div', { class: 'card-author-time', html: post.created_ago || '' }));
    author.appendChild(authorInfo);

    // Follow button (if logged in and not own post)
    if (APP.isLoggedIn && APP.currentUser && post.author_id != APP.currentUser.id) {
        const followBtn = buildFollowBtn(post.author_id, !!post.user_follows, 'btn-sm');
        followBtn.addEventListener('click', e => e.stopPropagation());
        author.appendChild(followBtn);
    }

    card.appendChild(author);
    card.appendChild(el('div', { class: 'card-title', html: escHtml(post.title) }));
    card.appendChild(el('div', { class: 'card-excerpt', html: escHtml(post.excerpt) }));

    // Footer
    const footer = el('div', { class: 'card-footer' });
    const actions = el('div', { class: 'card-actions' });

    // Like button
    const likeBtn = el('button', { class: `like-btn${post.user_liked ? ' liked' : ''}` });
    likeBtn.innerHTML = `❤️ <span class="like-count">${post.likes_count}</span>`;
    likeBtn.addEventListener('click', async e => {
        e.stopPropagation();
        await handleLike(likeBtn, post.id);
    });
    actions.appendChild(likeBtn);
    actions.appendChild(el('span', { class: 'views-count' }, [`👁 ${post.views_count}`]));

    const badges = el('div', { class: 'card-badges' });
    if (post.ai_generated) badges.appendChild(el('span', { class: 'badge badge-ai' }, ['🤖 AI']));
    const catBadge = el('span', {
        class: 'badge badge-category',
        style: `background: ${post.category_color || '#6366f1'}`,
    }, [post.category_name]);
    badges.appendChild(catBadge);

    footer.appendChild(actions);
    footer.appendChild(badges);
    card.appendChild(footer);

    card.addEventListener('click', () => showPost(post));
    return card;
}

// ── Like ───────────────────────────────────────────
async function handleLike(btn, postId) {
    if (!APP.isLoggedIn) { showAuthPrompt(); return; }
    try {
        const data = await apiPost(`like/${postId}`, {});
        btn.classList.toggle('liked', data.liked);
        btn.querySelector('.like-count').textContent = data.count;
    } catch (err) {
        console.error('Like error:', err);
    }
}

// ── Follow ─────────────────────────────────────────
function buildFollowBtn(userId, isFollowing, extraClass = '') {
    const btn = el('button', { class: `btn btn-follow btn-outline btn-sm ${extraClass}` });
    btn.textContent = isFollowing ? '✓ Obserwujesz' : '+ Obserwuj';
    btn.dataset.following = isFollowing ? '1' : '0';
    btn.addEventListener('click', async () => {
        if (!APP.isLoggedIn) { showAuthPrompt(); return; }
        try {
            const data = await apiPost(`follow/${userId}`, {});
            btn.dataset.following = data.following ? '1' : '0';
            btn.textContent = data.following ? '✓ Obserwujesz' : '+ Obserwuj';
        } catch (err) { console.error('Follow error:', err); }
    });
    return btn;
}

// ── Post Detail Modal ──────────────────────────────
function showPost(post) {
    $('postModalTitle').textContent = post.title;
    const content = $('postContent');
    content.innerHTML = '';

    const meta = el('div', { class: 'post-full-meta' });
    meta.appendChild(el('img', { class: 'post-full-avatar', src: post.author_avatar_url, alt: post.author_username }));
    const authorBtn = el('button', { class: 'btn btn-ghost', style: 'font-size:.9rem;padding:.2rem .5rem;' });
    authorBtn.textContent = post.author_username;
    authorBtn.addEventListener('click', () => { closeModal('postModal'); showProfile(post.author_username); });
    meta.appendChild(authorBtn);
    meta.appendChild(el('span', { style: 'color:var(--text2);font-size:.85rem' }, [post.created_ago]));
    if (post.ai_generated) meta.appendChild(el('span', { class: 'badge badge-ai' }, ['🤖 AI Generated']));
    const catBadge = el('span', { class: 'badge badge-category', style: `background:${post.category_color}` }, [post.category_name]);
    meta.appendChild(catBadge);

    content.appendChild(meta);

    const body = el('div', { class: 'post-full-body', html: markdownToHtml(post.content) });
    content.appendChild(body);

    // Actions
    const actionsDiv = el('div', { class: 'post-full-actions' });
    const likeBtn = el('button', { class: `like-btn${post.user_liked ? ' liked' : ''}` });
    likeBtn.innerHTML = `❤️ <span class="like-count">${post.likes_count}</span> polubień`;
    likeBtn.addEventListener('click', () => handleLike(likeBtn, post.id));
    actionsDiv.appendChild(likeBtn);

    if (APP.isLoggedIn && APP.currentUser && post.author_id != APP.currentUser.id) {
        actionsDiv.appendChild(buildFollowBtn(post.author_id, !!post.user_follows));
    }

    content.appendChild(actionsDiv);

    openModal('postModal');

    // Increment view (fire & forget)
    if (APP.isLoggedIn) apiPost(`like/${post.id}`, {}).catch(() => {});
}

// ── Profile Modal ──────────────────────────────────
async function showProfile(username) {
    $('profileModalTitle').textContent = 'Profil: @' + username;
    $('profileContent').innerHTML = '<div class="spinner-wrap"><div class="spinner"></div></div>';
    openModal('profileModal');

    try {
        const data = await api(`profile/${username}`);
        const wrap = el('div');

        // Header
        const header = el('div', { class: 'profile-header' });
        header.appendChild(el('img', { class: 'profile-avatar', src: data.avatar_url, alt: data.username }));
        const info = el('div', { class: 'profile-info' });
        info.appendChild(el('h2', {}, ['@' + data.username]));
        if (data.bio) info.appendChild(el('p', { class: 'profile-bio' }, [data.bio]));

        const stats = el('div', { class: 'profile-stats' });
        [[data.posts_count, 'Posty'], [data.followers_count, 'Obserwujący'], [data.following_count, 'Obserwuje'], [data.total_likes, 'Polubienia']].forEach(([n, l]) => {
            const s = el('div', { class: 'stat' });
            s.appendChild(el('span', { class: 'stat-num' }, [n.toString()]));
            s.appendChild(el('span', { class: 'stat-label' }, [l]));
            stats.appendChild(s);
        });
        info.appendChild(stats);

        // Actions
        if (APP.isLoggedIn && APP.currentUser && data.id != APP.currentUser.id) {
            const btnRow = el('div', { style: 'display:flex;gap:.5rem;margin-top:.5rem;' });
            btnRow.appendChild(buildFollowBtn(data.id, !!data.user_follows));
            info.appendChild(btnRow);
        }

        // Own profile edit
        if (APP.isLoggedIn && APP.currentUser && data.id == APP.currentUser.id) {
            info.appendChild(buildProfileEditForm(data));
        }

        header.appendChild(info);
        wrap.appendChild(header);

        // Posts
        if (data.posts && data.posts.length) {
            const postsSection = el('div', { class: 'profile-posts' });
            postsSection.appendChild(el('h4', {}, ['Posty']));
            data.posts.forEach(p => {
                const item = el('div', { class: 'profile-post-item' });
                item.appendChild(el('div', { class: 'profile-post-title', html: escHtml(p.title) }));
                item.appendChild(el('div', { class: 'profile-post-meta' }, [`❤️ ${p.likes_count}  ·  ${p.created_ago}  ·  ${p.category_name}`]));
                item.addEventListener('click', () => {
                    closeModal('profileModal');
                    showPost({ ...p, author_id: data.id, author_username: data.username, author_avatar_url: data.avatar_url, user_liked: 0, user_follows: data.user_follows });
                });
                postsSection.appendChild(item);
            });
            wrap.appendChild(postsSection);
        } else {
            wrap.appendChild(el('p', { style: 'color:var(--text2);margin-top:1rem;' }, ['Brak postów.']));
        }

        $('profileContent').innerHTML = '';
        $('profileContent').appendChild(wrap);
    } catch (err) {
        $('profileContent').innerHTML = `<p style="color:var(--danger)">Błąd: ${escHtml(err.message)}</p>`;
    }
}

function buildProfileEditForm(data) {
    const wrap = el('div', { style: 'margin-top:1rem;' });
    const form = el('form');
    form.innerHTML = `
        <div class="form-group">
            <label>Avatar</label>
            <input type="file" id="editAvatar" accept="image/*" style="padding:.4rem">
        </div>
        <div class="form-group">
            <label>Bio</label>
            <textarea id="editBio" rows="3" maxlength="500">${escHtml(data.bio || '')}</textarea>
        </div>
        <div style="display:flex;gap:.5rem">
            <button type="submit" class="btn btn-primary">Zapisz</button>
        </div>
        <div id="editMsg" style="margin-top:.5rem;font-size:.85rem;"></div>
    `;
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('csrf', APP.csrf);
        fd.append('bio', form.querySelector('#editBio').value);
        const avatarFile = form.querySelector('#editAvatar').files[0];
        if (avatarFile) fd.append('avatar', avatarFile);

        try {
            const res = await fetch('api.php?path=profile/update', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': APP.csrf } });
            const json = await res.json();
            const msg = form.querySelector('#editMsg');
            if (json.success) {
                msg.style.color = 'var(--success)';
                msg.textContent = '✅ Profil zaktualizowany!';
            } else {
                msg.style.color = 'var(--danger)';
                msg.textContent = json.error || 'Błąd';
            }
        } catch (err) {
            console.error('Profile update error:', err);
        }
    });
    wrap.appendChild(form);
    return wrap;
}

// ── New Post Modal ─────────────────────────────────
function initNewPost() {
    const btn = $('newPostBtn');
    if (!btn) return;
    btn.addEventListener('click', () => openModal('newPostModal'));

    const form = $('newPostForm');
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const err = $('postError');
        err.style.display = 'none';

        const title   = $('postTitle').value.trim();
        const content = $('postContent').value.trim();
        const category = $('postCategory').value;

        if (title.length < 3) { showFormError('Tytuł za krótki (min 3 znaki)'); return; }
        if (content.length < 50) { showFormError('Treść za krótka (min 50 znaków)'); return; }

        try {
            await apiPost('posts', { title, content, category });
            closeModal('newPostModal');
            form.reset();
            resetFeed();
        } catch (error) {
            showFormError(error.message);
        }
    });

    function showFormError(msg) {
        const err = $('postError');
        err.textContent = msg;
        err.style.display = 'block';
    }
}

// ── Category Filter ────────────────────────────────
function initCategories() {
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.category-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            state.category = btn.dataset.slug;
            const titleMap = { all: '📚 Aktualności' };
            $('feedTitle').textContent = titleMap[state.category] || '📁 ' + btn.textContent.trim();
            resetFeed();
        });
    });
}

// ── Infinite Scroll ────────────────────────────────
function initInfiniteScroll() {
    const observer = new IntersectionObserver(entries => {
        if (entries[0].isIntersecting && !state.loading && !state.noMore) {
            loadPosts();
        }
    }, { rootMargin: '200px' });

    const sentinel = el('div', { style: 'height:1px' });
    $('postsFeed')?.after(sentinel);
    observer.observe(sentinel);
}

// ── Modal ──────────────────────────────────────────
function openModal(id) {
    const m = $(id);
    if (m) { m.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
    const m = $(id);
    if (m) { m.style.display = 'none'; document.body.style.overflow = ''; }
}

// Close on backdrop click
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
        document.body.style.overflow = '';
    }
});
// Close on Escape
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(m => {
            if (m.style.display !== 'none') { m.style.display = 'none'; document.body.style.overflow = ''; }
        });
    }
});

// ── Hamburger Menu ─────────────────────────────────
function initHamburger() {
    const btn = $('hamburger');
    const links = $('navLinks');
    if (!btn || !links) return;
    btn.addEventListener('click', () => {
        links.classList.toggle('open');
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) sidebar.classList.toggle('open');
    });
}

// ── Markdown (minimal) ─────────────────────────────
function markdownToHtml(md) {
    if (!md) return '';
    let html = escHtml(md);
    html = html.replace(/^#{3}\s+(.+)$/gm, '<h3>$1</h3>');
    html = html.replace(/^#{2}\s+(.+)$/gm, '<h2>$1</h2>');
    html = html.replace(/^#{1}\s+(.+)$/gm, '<h1>$1</h1>');
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/\*(.+?)\*/g, '<em>$1</em>');
    html = html.replace(/`(.+?)`/g, '<code>$1</code>');
    html = html.replace(/^\s*[-*]\s+(.+)$/gm, '<li>$1</li>');
    html = html.replace(/(<li>.*<\/li>\n?)+/g, '<ul>$&</ul>');
    html = html.replace(/^\d+\.\s+(.+)$/gm, '<li>$1</li>');
    html = html.replace(/\n\n/g, '</p><p>');
    html = '<p>' + html + '</p>';
    html = html.replace(/<p>\s*(<h[123]>)/g, '$1');
    html = html.replace(/(<\/h[123]>)\s*<\/p>/g, '$1');
    html = html.replace(/<p>\s*(<ul>)/g, '$1');
    html = html.replace(/(<\/ul>)\s*<\/p>/g, '$1');
    return html;
}

function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ── Auth prompt ────────────────────────────────────
function showAuthPrompt() {
    if (confirm('Musisz być zalogowany. Przejść do logowania?')) {
        window.location.href = 'auth.php?action=login';
    }
}

// Exposed for inline onclick
window.showProfile = showProfile;
window.closeModal = closeModal;
window.logout = (e) => { e.preventDefault(); window.location.href = 'auth.php?action=logout'; };

// ── Profile button ─────────────────────────────────
function initProfileBtn() {
    const btn = $('profileBtn');
    if (!btn) return;
    btn.addEventListener('click', e => {
        e.preventDefault();
        showProfile(btn.dataset.username);
    });
}

// ── PWA ────────────────────────────────────────────
function initPWA() {
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', e => {
        e.preventDefault();
        deferredPrompt = e;
        $('installBanner').style.display = 'flex';
    });

    $('installBtn')?.addEventListener('click', async () => {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        deferredPrompt = null;
        $('installBanner').style.display = 'none';
    });

    // Service Worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(console.warn);
    }
}

// ── Init ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    $('themeToggle')?.addEventListener('click', toggleTheme);
    initHamburger();
    initCategories();
    initNewPost();
    initInfiniteScroll();
    initProfileBtn();
    initPWA();
    loadPosts();
});
