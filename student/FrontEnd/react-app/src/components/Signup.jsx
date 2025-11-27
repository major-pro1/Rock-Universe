import React, { useState } from 'react'

export default function Signup(){
  const [fullName, setFullName] = useState('')
  const [studentNumber, setStudentNumber] = useState('')
  const [programYear, setProgramYear] = useState('')
  const [phone, setPhone] = useState('')
  const [message, setMessage] = useState('')

  function handleSubmit(e){
    e.preventDefault()
    if(!fullName || !studentNumber) { setMessage('Please provide name and student number'); return }
    const user = { id: 'u_'+Math.random().toString(36).slice(2,9), fullName, studentNumber, programYear, phone }
    // Save into the same localStorage key used by the legacy site so pages stay in sync
    let users = JSON.parse(localStorage.getItem('rockUsers') || '[]')
    users.push(user)
    localStorage.setItem('rockUsers', JSON.stringify(users))
    localStorage.setItem('rockUser', JSON.stringify(user))
    setMessage('Account created and signed in — redirecting to profile...')
    setTimeout(()=> window.location.hash = '#/profile', 700)
  }

  return (
    <div className="card animated-card">
      <h2>Create an account</h2>
      <form onSubmit={handleSubmit} className="form">
        <label>Full name<input value={fullName} onChange={e=>setFullName(e.target.value)} placeholder="Alice Mwaba"/></label>
        <label>Student number<input value={studentNumber} onChange={e=>setStudentNumber(e.target.value)} placeholder="A001"/></label>
        <label>Program / Year<input value={programYear} onChange={e=>setProgramYear(e.target.value)} placeholder="CompSci 2"/></label>
        <label>Phone<input value={phone} onChange={e=>setPhone(e.target.value)} placeholder="0971..."/></label>
        <div style={{display:'flex',gap:8,marginTop:12}}>
          <button type="submit" className="btn-primary">Create Account</button>
          <button type="button" className="btn-secondary" onClick={()=>{ window.location.hash='#/profile' }}>View Profile</button>
        </div>
        {message && <div className="form-message">{message}</div>}
      </form>
    </div>
  )
}
