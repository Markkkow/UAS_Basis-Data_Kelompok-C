<?php

namespace App\Http\Controllers;

use App\Services\DwAnalyticsService;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        // Set DW_DB_CONNECTION di .env bila DW berada di koneksi/database terpisah dari OLTP.
        $service = new DwAnalyticsService(DB::connection(config('database.dw_connection')));
        $data = $service->all();

        return view('admin.analytics', ['data' => $data]);
    }
}
