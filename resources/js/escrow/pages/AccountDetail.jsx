import React, { useEffect, useMemo, useState } from 'react'
import { useParams, Link } from 'react-router-dom'

function formatDT(dt) {
    return String(dt).replace('T', ' ').slice(0, 16)
}

export default function AccountDetail() {
    const { id } = useParams()

    const [account, setAccount] = useState(null)
    const [tx, setTx] = useState([])
    const [loading, setLoading] = useState(true)
    const [err, setErr] = useState('')

    // modal state
    const [showModal, setShowModal] = useState(false)

    // form state
    const [memo, setMemo] = useState('')
    const [type, setType] = useState('credit')
    const [amount, setAmount] = useState('')
    const [submitting, setSubmitting] = useState(false)
    const [formErr, setFormErr] = useState('')

    const balance = useMemo(() => account?.balance ?? 0, [account])

    const load = () => {
        setLoading(true)
        setErr('')
        fetch(`/api/escrow/accounts/${id}`, { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(data => {
                setAccount(data.account)
                setTx(data.transactions || [])
            })
            .catch(() => setErr('Failed to load account'))
            .finally(() => setLoading(false))
    }

    useEffect(() => { load() }, [id])

    const openModal = () => {
        setFormErr('')
        setMemo('')
        setType('credit')
        setAmount('')
        setShowModal(true)
    }

    const closeModal = () => {
        if (submitting) return
        setShowModal(false)
    }

    useEffect(() => {
        if (!showModal) return
        const onKey = (e) => {
            if (e.key === 'Escape') closeModal()
        }
        window.addEventListener('keydown', onKey)
        return () => window.removeEventListener('keydown', onKey)
    }, [showModal, submitting])

    const submit = async (e) => {
        e.preventDefault()
        setFormErr('')
        setSubmitting(true)

        try {
            const res = await fetch(`/api/escrow/accounts/${id}/transactions`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    ESC_TRANSDEC: memo,
                    type,
                    amount: Number(amount),
                }),
            })

            const data = await res.json()
            if (!res.ok) {
                const msg =
                    data?.errors?.amount?.[0] ||
                    data?.errors?.ESC_TRANSDEC?.[0] ||
                    data?.message ||
                    'Failed to add transaction'
                setFormErr(msg)
                return
            }

            setShowModal(false)
            load()
        } finally {
            setSubmitting(false)
        }
    }

    if (loading) {
        return (
            <div className="card">
                <div className="subtle">Loading…</div>
            </div>
        )
    }

    if (err) {
        return (
            <div className="card">
                <div className="error">{err}</div>
            </div>
        )
    }

    if (!account) return null

    return (
        <div className="card">
            <div style={{ marginBottom: 10 }}>
                <Link to="/">← Back</Link>
            </div>

            <h2 className="section-title">
                Account #{account.ESC_ACCTID} — {account.ACCT_TYPE_NAME} #{account.ACCT_OWNER_ID}
            </h2>

            <div className="kv">
                <span className="pill">Label: <b>{account.ACCT_NAME || '(no label)'}</b></span>
                <span className="pill">Balance: <b>${Number(balance).toFixed(2)}</b></span>
            </div>

            <div className="row-between" style={{ marginTop: 10, marginBottom: 12 }}>
                <h3 className="section-title" style={{ margin: 0 }}>Transactions</h3>

                <div style={{ display: 'flex', gap: 10, flexWrap: 'wrap' }}>
                    <button className="btn btn-primary" onClick={openModal}>
                        + Add Transaction
                    </button>

                    <a
                        className="btn"
                        href={`/api/escrow/accounts/${id}/pdf`}
                        target="_blank"
                        rel="noreferrer"
                        title="Download PDF account statement"
                    >
                        📄 Download PDF
                    </a>
                </div>
            </div>

            {/* ✅ Mobile-friendly wrapper */}
            <div className="table-wrap">
                <table className="table">
                    <thead>
                    <tr>
                        <th style={{ width: 160 }}>Date</th>
                        <th>Memo</th>
                        <th className="money" style={{ width: 120 }}>Credit</th>
                        <th className="money" style={{ width: 120 }}>Debit</th>
                    </tr>
                    </thead>
                    <tbody>
                    {tx.map(t => (
                        <tr key={t.ESC_TRANSID}>
                            <td>{formatDT(t.ESC_TRANS_DATE_TIME)}</td>
                            <td>{t.ESC_TRANSDEC}</td>
                            <td className="money">${Number(t.ESC_TRANSCREDIT).toFixed(2)}</td>
                            <td className="money">${Number(t.ESC_TRANSDEBIT).toFixed(2)}</td>
                        </tr>
                    ))}
                    </tbody>
                </table>
            </div>

            {/* Modal */}
            {showModal && (
                <div
                    className="modal-overlay"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Add Transaction"
                    onMouseDown={(e) => {
                        if (e.target === e.currentTarget) closeModal()
                    }}
                >
                    <div className="modal" onMouseDown={(e) => e.stopPropagation()}>
                        <div className="modal-header">
                            <div>
                                <div className="modal-title">Add Transaction</div>
                                <div className="subtle" style={{ fontSize: 12 }}>
                                    Account #{account.ESC_ACCTID} • {account.ACCT_TYPE_NAME} #{account.ACCT_OWNER_ID}
                                </div>
                            </div>
                            <button className="modal-close" onClick={closeModal} aria-label="Close">
                                ✕
                            </button>
                        </div>

                        <form onSubmit={submit}>
                            <div className="modal-body">
                                <div className="field">
                                    <div className="label">Memo</div>
                                    <input
                                        className="input"
                                        value={memo}
                                        onChange={e => setMemo(e.target.value)}
                                        maxLength={120}
                                        placeholder="Example: Week 9 Security Deposit"
                                        required
                                        autoFocus
                                    />
                                    <div className="help">Max 120 characters.</div>
                                </div>

                                <div className="field">
                                    <div className="label">Type</div>
                                    <select className="select" value={type} onChange={e => setType(e.target.value)}>
                                        <option value="credit">Deposit (Credit)</option>
                                        <option value="debit">Withdrawal (Debit)</option>
                                    </select>
                                </div>

                                <div className="field">
                                    <div className="label">Amount</div>
                                    <input
                                        className="input"
                                        value={amount}
                                        onChange={e => setAmount(e.target.value)}
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="0.00"
                                        required
                                    />
                                    <div className="help">
                                        Debits are blocked if they exceed balance (no-negative default).
                                    </div>
                                </div>

                                {formErr && <div className="error">{formErr}</div>}
                            </div>

                            <div className="modal-actions">
                                <button type="button" className="btn" onClick={closeModal} disabled={submitting}>
                                    Cancel
                                </button>
                                <button className="btn btn-primary" disabled={submitting}>
                                    {submitting ? 'Saving…' : 'Add'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    )
}
