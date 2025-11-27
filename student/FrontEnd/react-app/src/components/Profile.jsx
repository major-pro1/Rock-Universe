import React, { useEffect, useState } from 'react'

export default function Profile(){
  const [user,setUser] = useState(null)

  useEffect(()=>{
    try{
      const u = JSON.parse(localStorage.getItem('rockUser') || 'null')
      if(u) setUser(u)
    }catch(e){ setUser(null) }
  },[])

  if(!user) return (
    <div className="card"> 
      <h2>No profile</h2>
      <p>You are not signed in. Create an account first.</p>
      <a href="#/signup" className="btn-primary">Signup</a>
    </div>
  )

  return (
    <div className="card profile-card">
      <div style={{display:'flex',gap:16,alignItems:'center'}}>
        <div className="avatar-large">{(user.fullName||'U').split(' ').map(n=>n[0]).slice(0,2).join('').toUpperCase()}</div>
        <div>
          <h2 style={{margin:0}}>{user.fullName}</h2>
          <div className="meta">{user.programYear || user.program || ''} {user.studentNumber ? '• '+user.studentNumber : ''}</div>
        </div>
      </div>
      <div style={{marginTop:12}}>
        <h3>About</h3>
        <p className="muted">Phone: {user.phone || '—'}</p>
        <p className="muted">Joined (demo): {user.id}</p>
      </div>
      <div style={{marginTop:12}}>
        <a href="/index.html?openProfile=1" className="btn-secondary">Open in Main App Profile</a>
      </div>
    </div>
  )
}
