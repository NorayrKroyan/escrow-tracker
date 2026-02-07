<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DriverPerformanceController extends Controller
{
    /**
     * GET /api/driver-performance/filters
     * Returns distinct clients/carriers/basins for dropdowns.
     */
    public function filters()
    {
        // Trim to avoid duplicates from trailing spaces/tabs
        $clients = DB::table('fatloads')
            ->selectRaw("DISTINCT TRIM(client_name) AS client_name")
            ->whereNotNull('client_name')
            ->whereRaw("TRIM(client_name) <> ''")
            ->orderBy('client_name')
            ->pluck('client_name');

        $carriers = DB::table('fatloads')
            ->selectRaw("DISTINCT TRIM(carrier_name) AS carrier_name")
            ->whereNotNull('carrier_name')
            ->whereRaw("TRIM(carrier_name) <> ''")
            ->orderBy('carrier_name')
            ->pluck('carrier_name');

        $basins = DB::table('fatloads')
            ->selectRaw("DISTINCT TRIM(basin_name) AS basin_name")
            ->whereNotNull('basin_name')
            ->whereRaw("TRIM(basin_name) <> ''")
            ->orderBy('basin_name')
            ->pluck('basin_name');

        return response()->json([
            'clients'  => $clients,
            'carriers' => $carriers,
            'basins'   => $basins,
        ]);
    }

    /**
     * GET /api/driver-performance/date-ranges
     * Returns standard presets.
     */
    public function dateRanges()
    {
        $today = Carbon::today();

        $thisWeekStart = $today->copy()->startOfWeek(Carbon::SUNDAY);
        $lastWeekStart = $thisWeekStart->copy()->subWeek();
        $lastWeekEnd   = $thisWeekStart->copy()->subDay();

        $thisMonthStart = $today->copy()->startOfMonth();
        $lastMonthStart = $today->copy()->subMonth()->startOfMonth();
        $lastMonthEnd   = $today->copy()->subMonth()->endOfMonth();

        $thisQuarterStart = $today->copy()->firstOfQuarter();
        $lastQuarterStart = $thisQuarterStart->copy()->subQuarter();
        $lastQuarterEnd   = $thisQuarterStart->copy()->subDay();

        $ranges = [
            ['key' => 'today',      'label' => 'Today',      'from' => $today->toDateString(), 'to' => $today->toDateString()],
            ['key' => 'yesterday',  'label' => 'Yesterday',  'from' => $today->copy()->subDay()->toDateString(), 'to' => $today->copy()->subDay()->toDateString()],
            ['key' => '2_days_ago', 'label' => '2 Days Ago', 'from' => $today->copy()->subDays(2)->toDateString(), 'to' => $today->copy()->subDays(2)->toDateString()],
            ['key' => '3_days_ago', 'label' => '3 Days Ago', 'from' => $today->copy()->subDays(3)->toDateString(), 'to' => $today->copy()->subDays(3)->toDateString()],

            ['key' => 'this_week',     'label' => 'This Week',     'from' => $thisWeekStart->toDateString(), 'to' => $today->toDateString()],
            ['key' => 'last_week',     'label' => 'Last Week',     'from' => $lastWeekStart->toDateString(), 'to' => $lastWeekEnd->toDateString()],
            ['key' => 'two_weeks_ago', 'label' => 'Two Weeks Ago', 'from' => $lastWeekStart->copy()->subWeek()->toDateString(), 'to' => $lastWeekStart->copy()->subDay()->toDateString()],

            ['key' => 'this_month',   'label' => 'This Month',   'from' => $thisMonthStart->toDateString(), 'to' => $today->toDateString()],
            ['key' => 'last_month',   'label' => 'Last Month',   'from' => $lastMonthStart->toDateString(), 'to' => $lastMonthEnd->toDateString()],
            ['key' => '2_months_ago', 'label' => '2 Months Ago', 'from' => $today->copy()->subMonths(2)->startOfMonth()->toDateString(), 'to' => $today->copy()->subMonths(2)->endOfMonth()->toDateString()],
            ['key' => '3_months_ago', 'label' => '3 Months Ago', 'from' => $today->copy()->subMonths(3)->startOfMonth()->toDateString(), 'to' => $today->copy()->subMonths(3)->endOfMonth()->toDateString()],

            ['key' => 'this_quarter', 'label' => 'This Quarter', 'from' => $thisQuarterStart->toDateString(), 'to' => $today->toDateString()],
            ['key' => 'last_quarter', 'label' => 'Last Quarter', 'from' => $lastQuarterStart->toDateString(), 'to' => $lastQuarterEnd->toDateString()],
            ['key' => 'year_to_date', 'label' => 'Year To Date', 'from' => $today->copy()->startOfYear()->toDateString(), 'to' => $today->toDateString()],
        ];

        return response()->json($ranges);
    }

    /**
     * GET /api/driver-performance/report
     * Uses delivery_time day windows:
     *   delivery_time >= from 00:00:00
     *   delivery_time <  (to + 1 day) 00:00:00
     */
    public function report(Request $request)
    {
        $request->validate([
            'from'    => 'required|date',
            'to'      => 'required|date',
            'client'  => 'nullable|string',
            'carrier' => 'nullable|string',
            'basin'   => 'nullable|string',
        ]);

        $from = $request->query('from');
        $to   = $request->query('to');

        $start = Carbon::parse($from)->startOfDay();
        $endExcl = Carbon::parse($to)->addDay()->startOfDay();

        $client  = $request->query('client') ?? 'all';
        $carrier = $request->query('carrier') ?? 'all';
        $basin   = $request->query('basin') ?? 'all';

        $base = DB::table('fatloads')
            ->whereRaw("TRIM(COALESCE(carrier_name,'')) <> ''")
            ->where('delivery_time', '>=', $start)
            ->where('delivery_time', '<', $endExcl);

        if ($client !== 'all') {
            $base->whereRaw("TRIM(client_name) = ?", [$client]);
        }

        if ($carrier !== 'all') {
            $base->whereRaw("TRIM(carrier_name) = ?", [$carrier]);
        }

        if ($basin !== 'all') {
            $base->whereRaw("TRIM(basin_name) = ?", [$basin]);
        }

        $summary = (clone $base)->selectRaw("
            COUNT(DISTINCT CONCAT(TRIM(first_name),'|',TRIM(last_name))) AS drivers,
            SUM(COALESCE(carrier_pay,0)) AS carrier_gross,
            COUNT(id_load) AS loads,
            SUM(COALESCE(tons,0)) AS tons,
            SUM(COALESCE(margin_total,0)) AS margin,
            SUM(COALESCE(client_pay,0)) AS client_pay,

            CASE
              WHEN COUNT(id_load)=0 THEN 0
              ELSE SUM(COALESCE(margin_total,0)) / COUNT(id_load)
            END AS vh_per_load,

            CASE
              WHEN SUM(COALESCE(client_pay,0))=0 THEN 0
              ELSE (SUM(COALESCE(margin_total,0)) / SUM(COALESCE(client_pay,0))) * 100
            END AS vh_margin_pct
        ")->first();

        $rows = (clone $base)->selectRaw("
            TRIM(last_name)  AS last_name,
            TRIM(first_name) AS first_name,

            -- FIX per client comment:
            -- Truck revenue must be SUM(carrier_pay), not SUM(client_pay)
            SUM(COALESCE(carrier_pay,0)) AS truck_revenue,

            COUNT(id_load) AS load_count,
            SUM(COALESCE(tons,0)) AS tons,
            TRIM(carrier_name) AS carrier_name,
            TRIM(basin_name) AS basin_name,
            TRIM(client_name) AS client_name,
            SUM(COALESCE(margin_total,0)) AS margin_generated,
            SUM(COALESCE(client_pay,0)) AS client_billing
        ")
            ->groupByRaw("
                TRIM(last_name),
                TRIM(first_name),
                TRIM(carrier_name),
                TRIM(basin_name),
                TRIM(client_name)
            ")
            ->orderByDesc('truck_revenue')
            ->get()
            ->map(function ($r) {
                $r->truck_revenue    = round((float) $r->truck_revenue, 2);
                $r->tons             = round((float) $r->tons, 2);
                $r->margin_generated = round((float) $r->margin_generated, 2);
                $r->client_billing   = round((float) $r->client_billing, 2);
                $r->load_count       = (int) $r->load_count;
                return $r;
            });

        return response()->json([
            'filters' => [
                'from'   => $from,
                'to'     => $to,
                'client' => $client,
                'carrier'=> $carrier,
                'basin'  => $basin,
            ],
            'summary' => [
                'drivers'       => (int) ($summary->drivers ?? 0),
                'carrier_gross' => round((float) ($summary->carrier_gross ?? 0), 2),
                'loads'         => (int) ($summary->loads ?? 0),
                'tons'          => round((float) ($summary->tons ?? 0), 2),
                'vh_per_load'   => round((float) ($summary->vh_per_load ?? 0), 2),
                'vh_margin_pct' => round((float) ($summary->vh_margin_pct ?? 0), 2),
                'margin'        => round((float) ($summary->margin ?? 0), 2),
                'client_pay'    => round((float) ($summary->client_pay ?? 0), 2),
            ],
            'rows' => $rows,
        ]);
    }
}
