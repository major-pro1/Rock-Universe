// profile_ui.js – lightweight wiring for profile UI
// Handles: profile photo edit overlay, timeline button -> timelinePage, friends button -> friendsPage,
// messenger close button, and removes legacy profile-tabs UI if present.

document.addEventListener('DOMContentLoaded', () => {
    // Wire cover edit (existing inputs still present in index.html)
    const editProfilePhotoBtn = document.getElementById('editProfilePhotoBtn');
    const profileInput = document.getElementById('profileInput');
    const profileImage = document.getElementById('profileImage');
    const profileInitials = document.getElementById('profileInitials');

    if (editProfilePhotoBtn && profileInput) {
        editProfilePhotoBtn.addEventListener('click', () => profileInput.click());
    }

    // Cover edit wiring
    const editCoverBtn = document.getElementById('editCoverBtn');
    const coverInput = document.getElementById('coverInput');
    const coverImage = document.getElementById('coverImage');
    const removeCoverBtn = document.getElementById('removeCoverBtn');

    function getCsrf() {
        return sessionStorage.getItem('csrf') || sessionStorage.getItem('csrfToken') || sessionStorage.getItem('csrf_token') || window.csrfToken || null;
    }

    if (editCoverBtn && coverInput) {
        editCoverBtn.addEventListener('click', () => coverInput.click());
    }

    if (coverInput) {
        coverInput.addEventListener('change', async (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = async () => {
                const dataUrl = reader.result;
                if (coverImage) coverImage.src = dataUrl;
                // update local UI/currentUser if available
                try {
                    const stored = JSON.parse(localStorage.getItem('currentUser') || 'null');
                    if (stored) { stored.coverPhoto = dataUrl; localStorage.setItem('currentUser', JSON.stringify(stored)); }
                } catch(e){}

                // Try to create a post announcing the cover change on server (include CSRF) - fallback to local
                const payload = { content: 'Updated cover photo', media: dataUrl, mediaType: 'photo', type: 'photo' };
                try {
                    const headers = { 'Content-Type': 'application/json' };
                    const csrf = getCsrf(); if (csrf) headers['X-CSRF-Token'] = csrf;
                    const res = await fetch('../api/posts/create.php', { method: 'POST', headers, body: JSON.stringify(payload) });
                    const j = await res.json();
                    if (j && j.success) {
                        // success - nothing more to do (server will surface post)
                        console.log('cover posted to server');
                        return;
                    }
                } catch (err) { console.warn('cover post failed', err); }

                // fallback local: create a local post object
                try {
                    const posts = JSON.parse(localStorage.getItem('posts') || '[]');
                    posts.push({ id: generateId(), userId: (JSON.parse(localStorage.getItem('currentUser')||'null')||{}).id || 'me', content: 'Updated cover photo', media: dataUrl, mediaType: 'photo', type: 'photo', reactions: {}, comments: [], createdAt: new Date().toISOString() });
                    localStorage.setItem('posts', JSON.stringify(posts));
                    if (typeof loadPosts === 'function') loadPosts();
                } catch(e){ console.warn('local fallback failed', e); }
            };
            reader.readAsDataURL(file);
        });
    }

    if (removeCoverBtn) {
        removeCoverBtn.addEventListener('click', async () => {
            if (coverImage) { coverImage.src = ''; coverImage.style.display = 'none'; }
            try { const stored = JSON.parse(localStorage.getItem('currentUser') || 'null'); if (stored) { stored.coverPhoto = ''; localStorage.setItem('currentUser', JSON.stringify(stored)); } } catch(e){}
            // create a lightweight post about removal (local only or attempt server)
            try {
                const headers = {'Content-Type':'application/json'}; const csrf = getCsrf(); if(csrf) headers['X-CSRF-Token']=csrf;
                await fetch('../api/posts/create.php', { method:'POST', headers, body: JSON.stringify({ content: 'Removed cover photo', media: '', type: 'text' }) });
            } catch(e){ /* ignore server error, create local fallback */ }
            try { const posts = JSON.parse(localStorage.getItem('posts') || '[]'); posts.push({ id: generateId(), userId: (JSON.parse(localStorage.getItem('currentUser')||'null')||{}).id || 'me', content: 'Removed cover photo', media: '', mediaType: null, type:'text', reactions:{}, comments:[], createdAt: new Date().toISOString() }); localStorage.setItem('posts', JSON.stringify(posts)); if (typeof loadPosts === 'function') loadPosts(); } catch(e){}
        });
    }

    if (profileInput) {
        profileInput.addEventListener('change', async (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            // show preview
            const reader = new FileReader();
            reader.onload = () => {
                profileImage.src = reader.result;
                profileInitials.style.display = 'none';
                // store locally for demo (in a real app we'd upload to server)
                try { localStorage.setItem('me_profile_photo', reader.result); localStorage.setItem('currentUser', JSON.stringify(Object.assign({}, JSON.parse(localStorage.getItem('currentUser')||'{}'), { profilePhoto: reader.result }))); } catch(e) { /* ignore */ }
                // create a small profile-photo post (server when available, else local)
                (async () => {
                    const payload = { content: 'Updated profile photo', media: reader.result, mediaType: 'photo', type: 'photo' };
                    try {
                        const headers = {'Content-Type':'application/json'}; const csrf = getCsrf(); if(csrf) headers['X-CSRF-Token']=csrf;
                        const res = await fetch('../api/posts/create.php',{method:'POST',headers,body:JSON.stringify(payload)});
                        const data = await res.json(); if(data && data.success) return;
                    } catch(e) { /* server failed */ }
                    try { const posts = JSON.parse(localStorage.getItem('posts') || '[]'); posts.push({ id: generateId(), userId: (JSON.parse(localStorage.getItem('currentUser')||'null')||{}).id || 'me', content: 'Updated profile photo', media: reader.result, mediaType: 'photo', type: 'photo', reactions:{}, comments:[], createdAt: new Date().toISOString() }); localStorage.setItem('posts', JSON.stringify(posts)); if (typeof loadPosts === 'function') loadPosts(); } catch(e){}
                })();
            };
            reader.readAsDataURL(file);
        });
    }

    const removeProfilePhotoBtn = document.getElementById('removeProfilePhotoBtn');
    if (removeProfilePhotoBtn) {
        removeProfilePhotoBtn.addEventListener('click', () => {
            if (profileImage) { profileImage.src = ''; profileInitials.style.display = 'block'; }
            try { const u = JSON.parse(localStorage.getItem('currentUser')||'{}'); u.profilePhoto = ''; localStorage.setItem('currentUser', JSON.stringify(u)); } catch(e){}
            // optional: server update omitted to keep request simple
        });
    }

    // Timeline button - open timeline and ensure 'All' tab is active
    const timelinePrimaryBtn = document.getElementById('timelinePrimaryBtn');
    if (timelinePrimaryBtn) {
        timelinePrimaryBtn.addEventListener('click', () => {
            if (typeof showPage === 'function') {
                showPage('timelinePage');
                // set timeline nav to 'all'
                setTimeout(() => {
                    document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
                    const allTab = document.querySelector('.nav-tab[data-tab="all"]');
                    if (allTab) allTab.classList.add('active');
                    // trigger a load of posts
                    if (typeof loadPosts === 'function') loadPosts();
                }, 60);
            }
        });
    }

    // Friends button - open friends page and load friends
    const friendsPrimaryBtn = document.getElementById('friendsPrimaryBtn');
    if (friendsPrimaryBtn) {
        friendsPrimaryBtn.addEventListener('click', () => {
            if (typeof showPage === 'function') {
                showPage('friendsPage');
                if (typeof loadFriends === 'function') loadFriends();
            }
        });
    }

    // Close messenger button – returns user back to timeline/home
    const closeMessengerBtn = document.getElementById('closeMessengerBtn');
    if (closeMessengerBtn) {
        closeMessengerBtn.addEventListener('click', () => {
            const messenger = document.getElementById('messengerContainer');
            if (messenger) messenger.classList.remove('active');
            // Send user back to timeline (home area)
            if (typeof showPage === 'function') showPage('timelinePage');
        });
    }

    // Remove legacy profile-tabs visually if present (we removed markup server-side but keep defensive removal)
    const profileTabs = document.querySelector('.profile-tabs');
    if (profileTabs) profileTabs.remove();

    // Load saved profile photo if available
    try {
        const saved = localStorage.getItem('me_profile_photo');
        if (saved && profileImage) { profileImage.src = saved; document.getElementById('profileInitials').style.display = 'none'; }
    } catch(e) { /* ignore */ }

    // Accessibility: ensure timeline & friends buttons respond to keyboard
    [timelinePrimaryBtn, friendsPrimaryBtn, editProfilePhotoBtn].forEach(btn=>{
        if (!btn) return;
        btn.addEventListener('keydown', (ev) => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); btn.click(); } });
    });

    // If profile action buttons exist elsewhere, keep behavior consistent
    const viewTimelineBtn = document.getElementById('viewTimelineBtn');
    if (viewTimelineBtn && timelinePrimaryBtn) {
        viewTimelineBtn.addEventListener('click', () => timelinePrimaryBtn.click());
    }
    const viewFriendsBtn = document.getElementById('viewFriendsBtn');
    if (viewFriendsBtn && friendsPrimaryBtn) {
        viewFriendsBtn.addEventListener('click', () => friendsPrimaryBtn.click());
    }
});
