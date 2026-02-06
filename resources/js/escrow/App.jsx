import React from 'react'
import { Routes, Route, Link } from 'react-router-dom'
import Accounts from './pages/Accounts'
import AccountDetail from './pages/AccountDetail'

export default function App() {
    return (
        <div className="app-shell">
            <div className="topbar">
                <Link className="brand" to="/">Escrow Tracker</Link>
                <div className="subtle">Laravel + React</div>
            </div>

            <Routes>
                <Route path="/" element={<Accounts />} />
                <Route path="/accounts/:id" element={<AccountDetail />} />
            </Routes>
        </div>
    )
}
