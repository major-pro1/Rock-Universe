// virtual_classroom.js
// Handles WebSocket signaling, WebRTC peer connections, screen sharing, recording and chat
(function(){
  const apiBase = '../../BackEnd/api/virtual_classroom/';
  const wsUrl = (location.protocol === 'https:' ? 'wss' : 'ws') + '://' + (location.hostname || 'localhost') + ':8080';
  let ws = null;
  let myUser = null;
  let room = 'classroom-1'; // default room (could be dynamic)
  const pcs = {}; // peerId -> RTCPeerConnection
  const remoteStreams = {}; // peerId -> MediaStream
  let localStream = null;
  let mediaRecorder = null;
  let recordedChunks = [];

  async function init(){
    await loadUserAndFriends();
    connectWS();
    bindUI();
  }

  async function loadUserAndFriends(){
    // Prefer server-side session-backed user info, and server friends list
    try{
      const uRes = await fetch(apiBase + 'user.php', {credentials:'include'});
      const uJson = await uRes.json();
      if(uJson && uJson.success){ myUser = uJson.user; updateHeaderUser(); }
      // call friends endpoint first for real friends
      const fRes = await fetch(apiBase + 'friends.php', {credentials:'include'});
      if(fRes && fRes.ok){
        const fJson = await fRes.json();
        if(fJson && fJson.success) renderFriends(fJson.friends);
      } else {
        // fallback to listing all users if friends endpoint not available
        const fallback = await fetch(apiBase + 'users.php', {credentials:'include'});
        const fbJson = await fallback.json();
        if(fbJson && fbJson.success) renderFriends(fbJson.users);
      }
    }catch(e){
      console.warn('API load failed, falling back to localStorage', e);
      // load from index.html localStorage keys (rockUser, rockUsers, rockFriends)
      try{
        const raw = localStorage.getItem('rockUser');
        if(raw){
          const ru = JSON.parse(raw);
          // normalize fields to expected myUser shape
          myUser = {
            id: ru.id || ru.studentNumber || null,
            firstName: (ru.fullName||'').split(' ').slice(0,1).join(''),
            lastName: (ru.fullName||'').split(' ').slice(1).join(''),
            fullName: ru.fullName,
            studentNumber: ru.studentNumber || ru.student_number,
            program: ru.programYear || ru.program || '',
            profilePhoto: ru.avatar || ru.profilePhoto || null
          };
          updateHeaderUser();
        }
        // build friend list from rockFriends & rockUsers
        const users = JSON.parse(localStorage.getItem('rockUsers') || '[]');
        const friendsRel = JSON.parse(localStorage.getItem('rockFriends') || '[]');
        let friends = [];
        if(myUser && myUser.id){
          const myId = myUser.id;
          const myFriends = friendsRel.filter(f=> f.userId===myId && f.status==='friends').map(f=> f.friendId);
          friends = users.filter(u=> myFriends.includes(u.id)).map(u=> ({
            id: u.id,
            firstName: (u.fullName||'').split(' ').slice(0,1).join(''),
            lastName: (u.fullName||'').split(' ').slice(1).join(''),
            program: u.programYear || u.program || '',
            profilePhoto: u.avatar || u.profilePhoto || null,
            online: false
          }));
        }
        // if no friend relations, show other users as potential friends
        if(friends.length===0){
          friends = users.filter(u=> u.id !== (myUser && myUser.id)).map(u=> ({
            id: u.id,
            firstName: (u.fullName||'').split(' ').slice(0,1).join(''),
            lastName: (u.fullName||'').split(' ').slice(1).join(''),
            program: u.programYear || u.program || '',
            profilePhoto: u.avatar || u.profilePhoto || null,
            online: false
          }));
        }
        renderFriends(friends);
      }catch(err){ console.warn('localStorage fallback failed', err); }
    }
  }

  function updateHeaderUser(){
    const avatar = document.querySelector('.user-info .avatar');
    const name = document.querySelector('.user-info span');
    if(!myUser) return;
    if(avatar){
      if(myUser.profilePhoto) avatar.innerHTML = `<img src="${myUser.profilePhoto}" style="width:100%;height:100%;border-radius:50%"/>`;
      else avatar.textContent = ((myUser.firstName||myUser.fullName||'U').slice(0,1) + (myUser.lastName||'').slice(0,1)).toUpperCase();
    }
    if(name) name.textContent = myUser.fullName || ((myUser.firstName||'') + ' ' + (myUser.lastName||''));
  }

  function renderFriends(list){
    const wrap = document.querySelector('.friend-list');
    if(!wrap) return;
    wrap.innerHTML = '';
    list.forEach(u=>{
      const div = document.createElement('div'); div.className='friend-item';
      div.innerHTML = `
        <div class="friend-avatar">${((u.firstName||u.fullName||'').slice(0,1) + (u.lastName||'')).toUpperCase()}</div>
        <div class="friend-info"><div class="friend-name">${u.firstName ? (u.firstName + ' ' + (u.lastName||'')) : (u.fullName||'User')}</div><div class="friend-status ${u.online? 'status-online' : 'status-offline'}">${u.program||''}</div></div>
        <div class="friend-actions"><button class="btn-icon" data-user="${u.id}" title="Call"><i class="fas fa-video"></i></button></div>
      `;
      wrap.appendChild(div);
    });
    // wire call buttons
    wrap.querySelectorAll('.btn-icon').forEach(b=> b.addEventListener('click', ()=> alert('Invite/call placeholder')));
  }

  function connectWS(){
    ws = new WebSocket(wsUrl);
    ws.addEventListener('open', ()=>{
      console.log('WS open');
      if(myUser && myUser.id) ws.send(JSON.stringify({type:'identify', payload:{userId: myUser.id}}));
      ws.send(JSON.stringify({type:'join', payload:{room}}));
    });
    ws.addEventListener('message', ev=>{
      let msg = null; try{ msg = JSON.parse(ev.data); }catch(e){ return; }
      if(msg.type === 'message') onRoomMessage(msg.payload);
      if(msg.type === 'signal') onSignal(msg.payload);
      if(msg.type === 'presence') console.log('presence', msg.payload);
    });
    ws.addEventListener('close', ()=> setTimeout(connectWS, 2000));
  }

  function onRoomMessage(p){
    // append chat message
    const chatMessages = document.querySelector('.chat-messages');
    if(!chatMessages) return;
    const div = document.createElement('div');
    div.className = p.from === (myUser && myUser.id) ? 'message sent' : 'message received';
    const dt = new Date(p.ts || Date.now());
    div.innerHTML = `<div class="message-header"><span>${p.fromName||p.from}</span><span>${dt.getHours()}:${('0'+dt.getMinutes()).slice(-2)}</span></div><div>${escapeHtml(p.text)}</div>`;
    chatMessages.appendChild(div); chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  function onSignal(payload){
    const from = payload.from;
    const data = payload.data;
    if(!from) return;
    // ensure peer connection exists
    if(!pcs[from]) createPeer(from, false);
    const pc = pcs[from];
    if(data.sdp){
      pc.setRemoteDescription(new RTCSessionDescription(data.sdp)).then(async ()=>{
        if(data.sdp.type === 'offer'){
          const answer = await pc.createAnswer();
          await pc.setLocalDescription(answer);
          sendSignal({sdp: pc.localDescription});
        }
      });
    }
    if(data.candidate){
      pc.addIceCandidate(new RTCIceCandidate(data.candidate)).catch(e=>console.warn(e));
    }
  }

  function createPeer(peerId, isInitiator){
    const pc = new RTCPeerConnection({iceServers:[{urls:'stun:stun.l.google.com:19302'}]});
    pcs[peerId] = pc;
    // attach local tracks
    if(localStream) localStream.getTracks().forEach(t=> pc.addTrack(t, localStream));
    pc.ontrack = ev=>{
      remoteStreams[peerId] = ev.streams[0];
      renderRemoteVideos();
    };
    pc.onicecandidate = ev=>{ if(ev.candidate) sendSignal({candidate: ev.candidate}); };
    if(isInitiator){
      pc.createOffer().then(o=> pc.setLocalDescription(o)).then(()=> sendSignal({sdp: pc.localDescription}));
    }
    return pc;
  }

  function sendSignal(data){ if(!ws || ws.readyState !== WebSocket.OPEN) return; ws.send(JSON.stringify({type:'signal', payload:{data}})); }

  function renderRemoteVideos(){
    const grid = document.querySelector('.video-grid');
    if(!grid) return;
    // remove previous remote video items
    Array.from(grid.querySelectorAll('.remote-video-item')).forEach(n=> n.remove());
    Object.keys(remoteStreams).forEach(pid=>{
      const s = remoteStreams[pid];
      const div = document.createElement('div'); div.className='video-item remote-video-item';
      const vid = document.createElement('video'); vid.autoplay = true; vid.playsInline = true; vid.srcObject = s;
      div.appendChild(vid);
      const label = document.createElement('div'); label.className='user-label'; label.innerHTML = `<i class="fas fa-volume-up"></i> ${pid}`;
      div.appendChild(label);
      grid.appendChild(div);
    });
  }

  async function startLocalMedia(){
    if(localStream) return localStream;
    try{
      localStream = await navigator.mediaDevices.getUserMedia({video:true,audio:true});
      // show local preview
      const myPlaceholder = document.querySelector('.video-item .video-placeholder');
      if(myPlaceholder){
        myPlaceholder.innerHTML = '';
        const v = document.createElement('video'); v.autoplay=true; v.muted=true; v.playsInline=true; v.srcObject = localStream; myPlaceholder.appendChild(v);
      }
      // create peer connections for existing peers if ws known (we'll be initiator)
      // send a simple announce to cause others to create peers
      if(ws && ws.readyState === WebSocket.OPEN) sendSignal({announce:true});
      return localStream;
    }catch(e){ alert('Camera / microphone access denied or not available'); throw e; }
  }

  async function shareScreen(){
    try{
      const displayStream = await navigator.mediaDevices.getDisplayMedia({video:true});
      // replace video track in localStream and in peer connections
      const displayTrack = displayStream.getVideoTracks()[0];
      if(localStream){
        const senderTracks = [];
        Object.values(pcs).forEach(pc=>{
          pc.getSenders().forEach(sender=>{
            if(sender.track && sender.track.kind === 'video'){
              sender.replaceTrack(displayTrack).catch(()=>{});
            }
          });
        });
      }
      // when screen sharing stops, reload page to restore camera track (simpler fallback)
      displayTrack.onended = ()=> location.reload();
    }catch(e){ console.warn('Screen share failed', e); alert('Screen share failed'); }
  }

  function startRecording(){
    if(!localStream && Object.keys(remoteStreams).length===0){ alert('No media to record'); return; }
    const mixed = new MediaStream();
    // add local tracks first
    if(localStream) localStream.getTracks().forEach(t=> mixed.addTrack(t));
    // also add one remote stream's tracks as example (multi remote mix is complex)
    const firstRemote = Object.values(remoteStreams)[0];
    if(firstRemote) firstRemote.getTracks().forEach(t=> mixed.addTrack(t));

    mediaRecorder = new MediaRecorder(mixed, {mimeType: 'video/webm;codecs=vp8,opus'});
    recordedChunks = [];
    mediaRecorder.ondataavailable = e=> { if(e.data && e.data.size) recordedChunks.push(e.data); };
    mediaRecorder.onstop = ()=> uploadRecording();
    mediaRecorder.start();
    const btn = document.getElementById('recordSession'); if(btn) btn.textContent='Stop Recording'; btn.dataset.recording='1';
  }

  function stopRecording(){ if(mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop(); const btn=document.getElementById('recordSession'); if(btn) {btn.textContent='Record'; delete btn.dataset.recording;} }

  async function uploadRecording(){
    if(recordedChunks.length===0) return;
    const blob = new Blob(recordedChunks, {type:'video/webm'});
    const fd = new FormData(); fd.append('recording', blob, 'session_'+Date.now()+'.webm');
    try{
      const res = await fetch(apiBase + 'upload_recording.php', {method:'POST', body: fd, credentials:'include'});
      const j = await res.json();
      if(j.success) alert('Recording uploaded'); else alert('Upload failed');
    }catch(e){ console.warn(e); alert('Upload error'); }
  }

  function bindUI(){
    document.getElementById('startVideo')?.addEventListener('click', ()=> startLocalMedia().catch(()=>{}));
    document.getElementById('startAudio')?.addEventListener('click', ()=> startLocalMedia().catch(()=>{}));
    document.getElementById('shareScreen')?.addEventListener('click', shareScreen);
    document.getElementById('recordSession')?.addEventListener('click', ()=>{
      const btn = document.getElementById('recordSession');
      if(btn && btn.dataset.recording) stopRecording(); else startRecording();
    });
    // Home button opens index and tries to show profile
    document.getElementById('homeBtn')?.addEventListener('click', ()=>{
      window.location.href = '../index.html?openProfile=1';
    });
    const chatBtn = document.querySelector('.chat-input .btn');
    const chatInput = document.querySelector('.chat-input input');
    if(chatBtn) chatBtn.addEventListener('click', ()=>{
      const txt = chatInput.value.trim(); if(!txt) return; if(ws && ws.readyState===WebSocket.OPEN) ws.send(JSON.stringify({type:'message', payload:{text:txt}})); chatInput.value='';
    });
  }

  function escapeHtml(s){ if(!s) return ''; return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  // init on load
  document.addEventListener('DOMContentLoaded', init);

})();
