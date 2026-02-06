<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscrowTransaction extends Model
{
    protected $table = 'escrow_transactions';
    protected $primaryKey = 'ESC_TRANSID';
    public $timestamps = false;

    protected $fillable = [
        'ESC_TRANS_DATE_TIME','ESC_ACCTID','ACCT_TYPEID','ACCT_OWNER_ID',
        'ESC_TRANSDEC','ESC_TRANSCREDIT','ESC_TRANSDEBIT'
    ];
}
