<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EscrowAccount;
use App\Models\EscrowTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;


class EscrowController extends Controller
{
    // GET /api/escrow/accounts
    public function accounts()
    {
        // balances computed from ledger
        $accounts = DB::table('escrow_accounts as a')
            ->join('escrow_account_types as t', 't.ACCT_TYPEID', '=', 'a.ACCT_TYPEID')
            ->leftJoin('escrow_transactions as x', 'x.ESC_ACCTID', '=', 'a.ESC_ACCTID')
            ->selectRaw('
                a.ESC_ACCTID,
                a.ACCT_TYPEID,
                t.ACCT_TYPE_NAME,
                a.ACCT_OWNER_ID,
                a.ACCT_NAME,
                COALESCE(SUM(x.ESC_TRANSCREDIT),0) as credit_sum,
                COALESCE(SUM(x.ESC_TRANSDEBIT),0) as debit_sum,
                (COALESCE(SUM(x.ESC_TRANSCREDIT),0) - COALESCE(SUM(x.ESC_TRANSDEBIT),0)) as balance
            ')
            ->groupBy('a.ESC_ACCTID','a.ACCT_TYPEID','t.ACCT_TYPE_NAME','a.ACCT_OWNER_ID','a.ACCT_NAME')
            ->orderBy('a.ESC_ACCTID','desc')
            ->get();

        return response()->json(['accounts' => $accounts]);
    }

    // GET /api/escrow/accounts/{id}
    public function accountDetail($id)
    {
        $account = EscrowAccount::query()->where('ESC_ACCTID', $id)->firstOrFail();

        $type = DB::table('escrow_account_types')->where('ACCT_TYPEID', $account->ACCT_TYPEID)->first();

        $tx = $account->transactions()->get();

        $balance = $tx->sum('ESC_TRANSCREDIT') - $tx->sum('ESC_TRANSDEBIT');

        return response()->json([
            'account' => [
                'ESC_ACCTID' => $account->ESC_ACCTID,
                'ACCT_TYPEID' => $account->ACCT_TYPEID,
                'ACCT_TYPE_NAME' => $type?->ACCT_TYPE_NAME,
                'ACCT_OWNER_ID' => $account->ACCT_OWNER_ID,
                'ACCT_NAME' => $account->ACCT_NAME,
                'balance' => (float)$balance,
            ],
            'transactions' => $tx,
        ]);
    }

    // POST /api/escrow/accounts/{id}/transactions
    public function addTransaction(Request $request, $id)
    {
        $account = EscrowAccount::query()->where('ESC_ACCTID', $id)->firstOrFail();

        $data = $request->validate([
            'ESC_TRANS_DATE_TIME' => 'nullable|date',
            'ESC_TRANSDEC' => 'required|string|max:40',
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $amount = round((float)$data['amount'], 2);

        // compute balance (no negative by default)
        $sums = DB::table('escrow_transactions')
            ->where('ESC_ACCTID', $account->ESC_ACCTID)
            ->selectRaw('COALESCE(SUM(ESC_TRANSCREDIT),0) as c, COALESCE(SUM(ESC_TRANSDEBIT),0) as d')
            ->first();

        $balance = ((float)$sums->c) - ((float)$sums->d);

        if ($data['type'] === 'debit' && $amount > $balance) {
            throw ValidationException::withMessages([
                'amount' => "Insufficient escrow balance. Current balance: " . number_format($balance, 2),
            ]);
        }

        $credit = $data['type'] === 'credit' ? $amount : 0.00;
        $debit  = $data['type'] === 'debit'  ? $amount : 0.00;

        $tx = EscrowTransaction::create([
            'ESC_TRANS_DATE_TIME' => $data['ESC_TRANS_DATE_TIME'] ?? now(),
            'ESC_ACCTID' => $account->ESC_ACCTID,
            'ACCT_TYPEID' => $account->ACCT_TYPEID,
            'ACCT_OWNER_ID' => $account->ACCT_OWNER_ID,
            'ESC_TRANSDEC' => $data['ESC_TRANSDEC'],
            'ESC_TRANSCREDIT' => $credit,
            'ESC_TRANSDEBIT' => $debit,
        ]);

        return response()->json(['ok' => true, 'transaction' => $tx], 201);
    }

    public function pdf($id)
    {
        // Account
        $account = DB::table('escrow_accounts as a')
            ->join('escrow_account_types as t','t.ACCT_TYPEID','=','a.ACCT_TYPEID')
            ->where('a.ESC_ACCTID',$id)
            ->select(
                'a.*',
                't.ACCT_TYPE_NAME'
            )
            ->first();

        if (!$account) {
            abort(404);
        }

        // Transactions
        $tx = DB::table('escrow_transactions')
            ->where('ESC_ACCTID',$id)
            ->orderBy('ESC_TRANS_DATE_TIME')
            ->orderBy('ESC_TRANSID')
            ->get();

        // Balance
        $sum = DB::table('escrow_transactions')
            ->where('ESC_ACCTID',$id)
            ->selectRaw('SUM(ESC_TRANSCREDIT) c, SUM(ESC_TRANSDEBIT) d')
            ->first();

        $balance = (float)$sum->c - (float)$sum->d;

        // Generate PDF
        $pdf = Pdf::loadView('pdf.escrow', [
            'account' => $account,
            'tx' => $tx,
            'balance' => $balance
        ]);

        return $pdf->download("escrow_account_{$id}.pdf");
    }
}
