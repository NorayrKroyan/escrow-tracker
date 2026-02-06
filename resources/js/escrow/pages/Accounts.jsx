import React, { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'

export default function Accounts() {
    const [rows, setRows] = useState([])
    const [loading, setLoading] = useState(true)
    const [err, setErr] = useState('')

    useEffect(() => {
        setLoading(true)
        fetch('/api/escrow/accounts', { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(data => setRows(data.accounts || []))
            .catch(() => setErr('Failed to load accounts'))
            .finally(() => setLoading(false))
    }, [])

    if (loading) {
        return (
            <div className="card">
                <h2 className="section-title">Escrow Accounts</h2>
                <div className="subtle">Loading accounts…</div>
            </div>
        )
    }

    if (err) {
        return (
            <div className="card">
                <h2 className="section-title">Escrow Accounts</h2>
                <div className="error">{err}</div>
            </div>
        )
    }

    return (
        <div className="card">
            <h2 className="section-title">Escrow Accounts</h2>

            <div className="table-wrap">
                <table className="table">
                    <thead>
                    <tr>
                        <th>Account</th>
                        <th>Owner</th>
                        <th>Label</th>
                        <th className="money">Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    {rows.map(r => (
                        <tr key={r.ESC_ACCTID}>
                            <td>
                                <Link to={`/accounts/${r.ESC_ACCTID}`}>#{r.ESC_ACCTID}</Link>
                            </td>
                            <td>{r.ACCT_TYPE_NAME} #{r.ACCT_OWNER_ID}</td>
                            <td>{r.ACCT_NAME || '(no label)'}</td>
                            <td className="money">${Number(r.balance).toFixed(2)}</td>
                        </tr>
                    ))}
                    </tbody>
                </table>
            </div>

            <div className="help" style={{ marginTop: 10 }}>
                Tip: On mobile, swipe the table left/right to see all columns.
            </div>
        </div>
    )
}
