<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EscrowAccount extends Model
{
    protected $table = 'escrow_accounts';
    protected $primaryKey = 'ESC_ACCTID';
    public $timestamps = false;

    protected $fillable = ['ACCT_TYPEID','ACCT_NAME','ACCT_OWNER_ID'];

    public function transactions(): HasMany
    {
        return $this->hasMany(EscrowTransaction::class, 'ESC_ACCTID', 'ESC_ACCTID')
            ->orderBy('ESC_TRANS_DATE_TIME');
    }
}
