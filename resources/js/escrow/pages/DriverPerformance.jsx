import React, { useEffect, useMemo, useState } from 'react'

function fmtMoney(n) {
    const v = Number(n || 0)
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(v)
}

function fmtNumber(n, digits = 2) {
    const v = Number(n || 0)
    return v.toFixed(digits)
}

function todayISO() {
    const d = new Date()
    const y = d.getFullYear()
    const m = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    return `${y}-${m}-${day}`
}

export default function DriverPerformance() {
    const [clients, setClients] = useState([])
    const [carriers, setCarriers] = useState([])
    const [basins, setBasins] = useState([])
    const [ranges, setRanges] = useState([])

    const [client, setClient] = useState('all')
    const [carrier, setCarrier] = useState('all')
    const [basin, setBasin] = useState('all')

    const [rangeKey, setRangeKey] = useState('yesterday')
    const [from, setFrom] = useState(todayISO())
    const [to, setTo] = useState(todayISO())

    const [summary, setSummary] = useState(null)
    const [rows, setRows] = useState([])

    const [loading, setLoading] = useState(true)
    const [err, setErr] = useState('')

    useEffect(() => {
        let cancelled = false

        async function loadMeta() {
            setErr('')
            try {
                const [filtersRes, rangesRes] = await Promise.all([
                    fetch('/api/driver-performance/filters', { headers: { Accept: 'application/json' } }),
                    fetch('/api/driver-performance/date-ranges', { headers: { Accept: 'application/json' } }),
                ])

                const filtersJson = await filtersRes.json()
                const rangesJson = await rangesRes.json()

                if (cancelled) return

                setClients(filtersJson.clients || [])
                setCarriers(filtersJson.carriers || [])
                setBasins(filtersJson.basins || [])
                setRanges(Array.isArray(rangesJson) ? rangesJson : [])

                const desiredKey = 'yesterday'
                const list = Array.isArray(rangesJson) ? rangesJson : []
                const found = list.find(r => r?.key === desiredKey)
                const first = list[0]
                const initial = found || first

                if (initial?.from && initial?.to) {
                    setRangeKey(initial.key || desiredKey)
                    setFrom(initial.from)
                    setTo(initial.to)
                } else {
                    setRangeKey(desiredKey)
                    setFrom(todayISO())
                    setTo(todayISO())
                }
            } catch (e) {
                if (!cancelled) setErr('Failed to load filters/date ranges')
            }
        }

        loadMeta()
        return () => { cancelled = true }
    }, [])

    const selectedRange = useMemo(() => ranges.find(r => r.key === rangeKey), [ranges, rangeKey])

    useEffect(() => {
        if (!selectedRange) return
        if (selectedRange.from && selectedRange.to) {
            setFrom(selectedRange.from)
            setTo(selectedRange.to)
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [rangeKey])

    useEffect(() => {
        let cancelled = false

        async function loadReport() {
            if (!from || !to) return
            setLoading(true)
            setErr('')

            try {
                const qs = new URLSearchParams({
                    from,
                    to,
                    client: client || 'all',
                    carrier: carrier || 'all',
                    basin: basin || 'all',
                })

                const res = await fetch(`/api/driver-performance/report?${qs.toString()}`, {
                    headers: { Accept: 'application/json' },
                })
                const data = await res.json()

                if (cancelled) return

                if (!res.ok) {
                    const msg = data?.message || 'Failed to load report'
                    setErr(msg)
                    setSummary(null)
                    setRows([])
                    return
                }

                setSummary(data.summary || null)
                setRows(Array.isArray(data.rows) ? data.rows : [])
            } catch (e) {
                if (!cancelled) {
                    setErr('Failed to load report')
                    setSummary(null)
                    setRows([])
                }
            } finally {
                if (!cancelled) setLoading(false)
            }
        }

        loadReport()
        return () => { cancelled = true }
    }, [from, to, client, carrier, basin])

    const onManualDateChange = (nextFrom, nextTo) => {
        setRangeKey('custom')
        if (nextFrom !== undefined) setFrom(nextFrom)
        if (nextTo !== undefined) setTo(nextTo)
    }

    const headerBadgeText = useMemo(() => {
        const label = selectedRange?.label || (rangeKey === 'custom' ? 'Custom' : '')
        return label || ''
    }, [selectedRange, rangeKey])

    return (
        <div className="card dp-card dp-compact">
            <div className="dp-header dp-header-compact">
                <div className="dp-titleblock">
                    <h2 className="dp-title">Driver Performance</h2>
                    <div className="dp-subtitle">
                        Select Client / Carrier / Date Range to view top performers (data from <b>fatloads</b>).
                    </div>
                </div>

                {!!headerBadgeText && (
                    <div className="dp-range-badge" title="Current preset">
                        <span className="dp-range-icon">📅</span>
                        <span className="dp-range-label">{headerBadgeText}</span>
                    </div>
                )}
            </div>

            <div className="dp-filters dp-filters-compact">
                <div className="dp-filter dp-filter-compact">
                    <div className="label">Client</div>
                    <select className="select" value={client} onChange={(e) => setClient(e.target.value)}>
                        <option value="all">All Clients</option>
                        {clients.map(c => (
                            <option key={c} value={c}>{c}</option>
                        ))}
                    </select>
                </div>

                <div className="dp-filter dp-filter-compact">
                    <div className="label">Carrier</div>
                    <select className="select" value={carrier} onChange={(e) => setCarrier(e.target.value)}>
                        <option value="all">All Carriers</option>
                        {carriers.map(c => (
                            <option key={c} value={c}>{c}</option>
                        ))}
                    </select>
                </div>

                <div className="dp-filter dp-filter-compact">
                    <div className="label">Basin</div>
                    <select className="select" value={basin} onChange={(e) => setBasin(e.target.value)}>
                        <option value="all">All Basins</option>
                        {basins.map(b => (
                            <option key={b} value={b}>{b}</option>
                        ))}
                    </select>
                </div>

                <div className="dp-filter dp-filter-compact">
                    <div className="label">Date Range</div>
                    <select
                        className="select"
                        value={rangeKey}
                        onChange={(e) => setRangeKey(e.target.value)}
                    >
                        <option value="custom">Custom</option>
                        {ranges.map(r => (
                            <option key={r.key} value={r.key}>{r.label}</option>
                        ))}
                    </select>
                    <div className="help">Presets come from the backend date-range list.</div>
                </div>

                <div className="dp-filter dp-filter-compact dp-filter-dates">
                    <div className="label">From / To</div>
                    <div className="dp-dateinline">
                        <input
                            className="input"
                            type="date"
                            value={from}
                            onChange={(e) => onManualDateChange(e.target.value, undefined)}
                        />
                        <span className="dp-date-sep">→</span>
                        <input
                            className="input"
                            type="date"
                            value={to}
                            onChange={(e) => onManualDateChange(undefined, e.target.value)}
                        />
                    </div>
                    <div className="help">Uses delivery_time day windows (matches spreadsheet logic).</div>
                </div>
            </div>

            {err && (
                <div className="error" style={{ marginTop: 12 }}>{err}</div>
            )}

            <div className="dp-main">
                {!err && (
                    <div className="dp-summary-compact" aria-label="Summary">
                        <div className="dp-pill"><span className="k">Drivers</span><span className="v">{summary ? summary.drivers : '—'}</span></div>
                        <div className="dp-pill"><span className="k">Loads</span><span className="v">{summary ? summary.loads : '—'}</span></div>
                        <div className="dp-pill"><span className="k">Tons</span><span className="v">{summary ? fmtNumber(summary.tons, 2) : '—'}</span></div>
                        <div className="dp-pill"><span className="k">Carrier Gross</span><span className="v">{summary ? fmtMoney(summary.carrier_gross) : '—'}</span></div>
                        <div className="dp-pill"><span className="k">Client Pay</span><span className="v">{summary ? fmtMoney(summary.client_pay) : '—'}</span></div>
                        <div className="dp-pill"><span className="k">Margin</span><span className="v">{summary ? fmtMoney(summary.margin) : '—'}</span></div>
                        <div className="dp-pill"><span className="k">VH / Load</span><span className="v">{summary ? fmtMoney(summary.vh_per_load) : '—'}</span></div>
                        <div className="dp-pill"><span className="k">VH Margin %</span><span className="v">{summary ? `${fmtNumber(summary.vh_margin_pct, 2)}%` : '—'}</span></div>
                    </div>
                )}

                <div className="dp-perf-header dp-perf-header-compact">
                    <h3 className="dp-perf-title">Performance</h3>
                    <div className="dp-perf-meta">
                        {loading ? 'Loading…' : `${rows.length} rows`}
                    </div>
                </div>

                <div className="table-wrap dp-table-wrap">
                    <table className="table dp-table">
                        <thead>
                        <tr>
                            <th>Last</th>
                            <th>First</th>
                            <th className="money">Truck Revenue</th>
                            <th className="money">Load Count</th>
                            <th className="money">Tons</th>
                            <th>Carrier</th>
                            <th>Basin</th>
                            <th>Client</th>
                            <th className="money">Margin Gen</th>
                            <th className="money">Client Billing</th>
                        </tr>
                        </thead>
                        <tbody>
                        {!loading && rows.length === 0 && (
                            <tr>
                                <td colSpan={10} className="subtle">No data for selected filters.</td>
                            </tr>
                        )}

                        {rows.map((r, idx) => (
                            <tr
                                key={`${r.last_name}|${r.first_name}|${r.carrier_name}|${r.basin_name}|${r.client_name}|${idx}`}
                            >
                                <td className="dp-td-strong">{r.last_name}</td>
                                <td className="dp-td-strong">{r.first_name}</td>
                                <td className="money">{fmtMoney(r.truck_revenue)}</td>
                                <td className="money">{r.load_count}</td>
                                <td className="money">{fmtNumber(r.tons, 2)}</td>
                                <td>{r.carrier_name}</td>
                                <td>{r.basin_name || '—'}</td>
                                <td>{r.client_name || '—'}</td>
                                <td className="money">{fmtMoney(r.margin_generated)}</td>
                                <td className="money">{fmtMoney(r.client_billing)}</td>
                            </tr>
                        ))}
                        </tbody>
                    </table>
                </div>

                <div className="help dp-tip">
                    Tip: On mobile, swipe the table left/right to see all columns.
                </div>
            </div>
        </div>
    )
}
