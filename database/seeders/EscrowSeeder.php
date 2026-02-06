<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EscrowSeeder extends Seeder
{
    public function run(): void
    {
        // Account Types
        DB::table('escrow_account_types')->insert([
            ['ACCT_TYPE_NAME' => 'carrier', 'ACCT_TYPE_FLDNAME' => 'Carrier_ID'],
            ['ACCT_TYPE_NAME' => 'driver',  'ACCT_TYPE_FLDNAME' => 'Driver_ID'],
            ['ACCT_TYPE_NAME' => 'trailer', 'ACCT_TYPE_FLDNAME' => 'Trailer_ID'],
            ['ACCT_TYPE_NAME' => 'truck',   'ACCT_TYPE_FLDNAME' => 'Vehicle_ID'],
        ]);

        // Fake carriers
        DB::table('fake_carriers')->insert([
            ['Carrier_ID' => 10001, 'Carrier_Name' => 'ACME Logistics', 'MC_Number' => 'MC12345', 'Phone' => '+1-555-0101', 'created_at'=>now(), 'updated_at'=>now()],
            ['Carrier_ID' => 10002, 'Carrier_Name' => 'NorthStar Freight', 'MC_Number' => 'MC67890', 'Phone' => '+1-555-0102', 'created_at'=>now(), 'updated_at'=>now()],
        ]);

        // Fake trailer / vehicle for carrier 10001 (matches your sample “546” concept)
        DB::table('fake_trailers')->insert([
            ['Trailer_ID' => 546, 'Carrier_ID' => 10001, 'Unit_Number' => 'TR-546', 'Plate' => 'TR546', 'created_at'=>now(), 'updated_at'=>now()],
        ]);

        DB::table('fake_vehicles')->insert([
            ['Vehicle_ID' => 701, 'Carrier_ID' => 10001, 'Unit_Number' => 'TRUCK-701', 'Plate' => 'ABC701', 'VIN' => 'VIN701', 'created_at'=>now(), 'updated_at'=>now()],
        ]);

        DB::table('fake_drivers')->insert([
            ['Driver_ID' => 9001, 'Carrier_ID' => 10001, 'First_Name' => 'John', 'Last_Name' => 'Doe', 'Phone' => '+1-555-1111', 'created_at'=>now(), 'updated_at'=>now()],
        ]);

        // Create an escrow account for trailer 546 (type = trailer)
        $trailerTypeId = DB::table('escrow_account_types')->where('ACCT_TYPE_NAME', 'trailer')->value('ACCT_TYPEID');

        $escAcctId = DB::table('escrow_accounts')->insertGetId([
            'ACCT_TYPEID' => $trailerTypeId,
            'ACCT_NAME' => 'Security Deposit',
            'ACCT_OWNER_ID' => 546,
        ]);

        // Sample transactions like your sheet
        $rows = [
            ['2026-02-01 00:00:00', 'Opening Balance', 1000.00, 0.00],
            ['2026-02-08 00:00:00', 'Week 6 Security Deposit Pmt', 400.00, 0.00],
            ['2026-02-15 00:00:00', 'Week 7 Security Deposit', 400.00, 0.00],
            ['2026-02-22 00:00:00', 'Week 8 Security Deposit Pmt', 400.00, 0.00],
            ['2026-02-26 00:00:00', 'Trailer Repairs', 0.00, 658.00],
        ];

        foreach ($rows as [$dt, $memo, $credit, $debit]) {
            DB::table('escrow_transactions')->insert([
                'ESC_TRANS_DATE_TIME' => $dt,
                'ESC_ACCTID' => $escAcctId,
                'ACCT_TYPEID' => $trailerTypeId,
                'ACCT_OWNER_ID' => 546,
                'ESC_TRANSDEC' => $memo,
                'ESC_TRANSCREDIT' => $credit,
                'ESC_TRANSDEBIT' => $debit,
            ]);
        }
    }
}
