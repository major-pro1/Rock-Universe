import React, { useState, useEffect } from 'react'
import Signup from './components/Signup'
import Profile from './components/Profile'

export default function App(){
  const [route, setRoute] = useState(window.location.hash || '#/signup')
  useEffect(()=>{
    const onHash = ()=> setRoute(window.location.hash || '#/signup')
    window.addEventListener('hashchange', onHash)
    return ()=> window.removeEventListener('hashchange', onHash)
  },[])

  return (
    <div className="ru-app">
      <header className="ru-header">
        <div className="ru-logo">Rock Universe</div>
        <nav className="ru-nav">
          <a href="#/signup" className={route==='#/signup'? 'active' : ''}>Signup</a>
          <a href="#/profile" className={route==='#/profile'? 'active' : ''}>Profile</a>
          <a href="/index.html?openProfile=1" className="btn-home">Home</a>
        </nav>
      </header>
      <main className="ru-main">
        {route==='#/profile' ? <Profile /> : <Signup />}
      </main>
      <footer className="ru-footer">© Rock Universe — React demo</footer>
    </div>
  )
}
