(function(){
  function load(){
    let u = null;
    try{ u = JSON.parse(localStorage.getItem('vu_dashboard_user') || localStorage.getItem('rockUser') || 'null'); }catch(e){ u = null; }
    const bg = localStorage.getItem('vu_dashboard_bg') || '';
    render(u, bg);
    // wire Home button to open main profile
    const hb = document.getElementById('homeBtn');
    if(hb) hb.addEventListener('click', ()=> { window.location.href = 'index.html?openProfile=1'; });
  }

  function render(u, bg){
    const hero = document.getElementById('hero');
    const avatar = document.getElementById('avatar');
    const fullname = document.getElementById('fullname');
    const meta = document.getElementById('userMeta');
    const overview = document.getElementById('overviewText');

    if(bg) hero.style.backgroundImage = `url('${bg}')`;
    if(!u){
      fullname.textContent = 'Guest User';
      avatar.textContent = 'G';
      overview.textContent = 'No signed-in user detected. Sign in via the main site to view a personalized dashboard.';
      return;
    }
    const name = (u.firstName && u.lastName) ? (u.firstName + ' ' + u.lastName) : (u.fullName || u.firstName || 'User');
    fullname.textContent = name;
    avatar.textContent = (u.firstName||'U').slice(0,1).toUpperCase() + ((u.lastName||'').slice(0,1) || '');
    meta.textContent = `${u.program || u.programYear || ''} ${u.year ? '• ' + u.year : ''}`;

    // quick analysis using localStorage data
    const posts = JSON.parse(localStorage.getItem('rockPosts') || '[]');
    const users = JSON.parse(localStorage.getItem('rockUsers') || '[]');
    const friendsRel = JSON.parse(localStorage.getItem('rockFriends') || '[]');
    const myId = u.id || u.studentNumber || null;
    const friendCount = friendsRel.filter(f=> f.userId===myId && f.status==='friends').length;
    const classCount = Math.max(1, Math.floor(Math.random()*6));

    document.getElementById('postsCount').textContent = posts.filter(p=> p.userId===myId).length;
    document.getElementById('friendsCount').textContent = friendCount || users.length-1;
    document.getElementById('classesCount').textContent = classCount;

    overview.textContent = `Welcome back, ${name}. This dashboard displays a snapshot of your activity in Rock Universe.`;

    // sample activity
    const activity = document.getElementById('activity');
    const recent = posts.filter(p=> p.userId===myId).slice(0,5).map(p=> `• ${p.text ? p.text.substring(0,80) : '(image)'} — ${p.createdAt || ''}`);
    activity.innerHTML = recent.length? ('<div>'+recent.join('</div><div>')+'</div>') : '<div class="meta">No recent posts</div>';

    // tech insights (placeholder)
    document.getElementById('insights').innerHTML = '<div class="meta">System healthy. Last sync: ' + new Date().toLocaleString() + '</div>';
  }

  document.addEventListener('DOMContentLoaded', load);
})();