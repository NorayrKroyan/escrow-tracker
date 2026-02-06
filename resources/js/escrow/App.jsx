import React from 'react'
import { Routes, Route, Link, NavLink } from 'react-router-dom'
import Accounts from './pages/Accounts'
import AccountDetail from './pages/AccountDetail'
import DriverPerformance from './pages/DriverPerformance'

function TopNav() {
    const linkStyle = ({ isActive }) => ({
        padding: '8px 10px',
        borderRadius: 10,
        textDecoration: 'none',
        fontWeight: 800,
        color: isActive ? '#fff' : 'var(--text)',
        background: isActive ? 'var(--primary)' : 'transparent',
        border: isActive ? '1px solid var(--primary)' : '1px solid transparent',
    })

    return (
        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', alignItems: 'center' }}>
            <NavLink to="/" style={linkStyle} end>Escrow</NavLink>
            <NavLink to="/driver-performance" style={linkStyle}>Driver Performance</NavLink>
        </div>
    )
}

export default function App() {
    return (
        <div className="app-shell">
            <div className="topbar">
                <Link className="brand" to="/">Escrow Tracker</Link>
                <TopNav />
            </div>

            <Routes>
                <Route path="/" element={<Accounts />} />
                <Route path="/accounts/:id" element={<AccountDetail />} />
                <Route path="/driver-performance" element={<DriverPerformance />} />
            </Routes>
        </div>
    )
}
