// virtual_classroom_client.js
// Enhances virtual_classroom features: server-backed chat, recordings listing, and Home button enforcement
(function(){
  const apiBase = '../../BackEnd/api/virtual_classroom/';
  let currentRoom = 'classroom-1';

  async function init(){
    // wire home button explicitly to profile
    const home = document.getElementById('homeBtn');
    if(home) home.addEventListener('click', ()=> window.location.href = '../index.html?openProfile=1');

    // load recent chat and recordings
    await loadChat();
    await loadRecordings();

    // periodically refresh chat (simple polling fallback)
    setInterval(loadChat, 5000);
  }

  async function loadChat(){
    try{
      const res = await fetch(apiBase + 'chat.php?room=' + encodeURIComponent(currentRoom), {credentials:'include'});
      if(!res.ok) return;
      const j = await res.json();
      if(j && j.success){ renderChat(j.messages); }
    }catch(e){ console.warn('loadChat', e); }
  }

  function renderChat(messages){
    const wrap = document.querySelector('.chat-messages');
    if(!wrap) return;
    wrap.innerHTML = '';
    messages.forEach(m=>{
      const div = document.createElement('div');
      div.className = (m.user_id && window.__rockUserId && m.user_id == window.__rockUserId) ? 'message sent' : 'message received';
      const time = new Date(m.created_at || Date.now());
      div.innerHTML = `<div class="message-header"><span>${escapeHtml(m.user_name||'User')}</span><span>${time.getHours()}:${('0'+time.getMinutes()).slice(-2)}</span></div><div>${escapeHtml(m.message)}</div>`;
      wrap.appendChild(div);
    });
    wrap.scrollTop = wrap.scrollHeight;
  }

  async function sendChat(text){
    try{
      const body = {room: currentRoom, message: text};
      const res = await fetch(apiBase + 'chat.php', {method:'POST', credentials:'include', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)});
      const j = await res.json();
      if(j && j.success){ loadChat(); }
    }catch(e){ console.warn('sendChat', e); }
  }

  async function loadRecordings(){
    try{
      const res = await fetch(apiBase + 'recordings.php?room=' + encodeURIComponent(currentRoom), {credentials:'include'});
      if(!res.ok) return;
      const j = await res.json();
      if(j && j.success){ renderRecordings(j.recordings); }
    }catch(e){ console.warn('loadRecordings', e); }
  }

  function renderRecordings(list){
    const container = document.querySelector('.video-container');
    if(!container) return;
    const el = document.createElement('div');
    el.style.marginTop = '12px';
    el.innerHTML = '<h4 style="margin-bottom:8px;color:#ddd">Session Recordings</h4>' + (list.length? '' : '<div style="color:#aaa">No recordings yet</div>');
    list.slice(0,6).forEach(r=>{
      const a = document.createElement('a');
      a.href = (r.path && r.path.startsWith('/'))? r.path : ('../../' + (r.path||r.filename));
      a.target = '_blank';
      a.style.display='block';
      a.style.color='#9bd';
      a.style.marginBottom='6px';
      a.textContent = `${r.filename} - ${r.created_at}`;
      el.appendChild(a);
    });
    container.appendChild(el);
  }

  // wire send chat from existing UI
  document.addEventListener('DOMContentLoaded', ()=>{
    const chatBtn = document.querySelector('.chat-input .btn');
    const chatInput = document.querySelector('.chat-input input');
    if(chatBtn && chatInput){
      chatBtn.addEventListener('click', ()=>{ const txt = chatInput.value.trim(); if(!txt) return; sendChat(txt); chatInput.value=''; });
      chatInput.addEventListener('keypress', (e)=>{ if(e.key==='Enter'){ e.preventDefault(); const txt = chatInput.value.trim(); if(!txt) return; sendChat(txt); chatInput.value=''; } });
    }
    init();
  });

  function escapeHtml(s){ if(!s) return ''; return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

})();
