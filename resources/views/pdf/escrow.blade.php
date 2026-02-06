<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        h1 {
            margin-bottom: 5px;
        }

        .meta {
            margin-bottom: 15px;
        }

        table {
            width:100%;
            border-collapse: collapse;
        }

        th, td {
            border:1px solid #ccc;
            padding:6px;
            text-align:left;
        }

        th {
            background:#f2f6ff;
        }

        .right {
            text-align:right;
        }

        .total {
            font-weight:bold;
            background:#eef4ff;
        }

    </style>
</head>
<body>

<h1>Escrow Account Report</h1>

<div class="meta">
    <b>Account:</b> #{{ $account->ESC_ACCTID }} <br>
    <b>Owner:</b> {{ $account->ACCT_TYPE_NAME }} #{{ $account->ACCT_OWNER_ID }} <br>
    <b>Label:</b> {{ $account->ACCT_NAME ?? 'N/A' }} <br>
    <b>Generated:</b> {{ now() }}
</div>

<table>
    <thead>
    <tr>
        <th>Date</th>
        <th>Memo</th>
        <th class="right">Credit</th>
        <th class="right">Debit</th>
    </tr>
    </thead>

    <tbody>

    @foreach($tx as $t)
        <tr>
            <td>{{ $t->ESC_TRANS_DATE_TIME }}</td>
            <td>{{ $t->ESC_TRANSDEC }}</td>
            <td class="right">${{ number_format($t->ESC_TRANSCREDIT,2) }}</td>
            <td class="right">${{ number_format($t->ESC_TRANSDEBIT,2) }}</td>
        </tr>
    @endforeach

    <tr class="total">
        <td colspan="2">Final Balance</td>
        <td colspan="2" class="right">
            ${{ number_format($balance,2) }}
        </td>
    </tr>

    </tbody>
</table>

</body>
</html>
