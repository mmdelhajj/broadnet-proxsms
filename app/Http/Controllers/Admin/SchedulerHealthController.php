<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaskRun;
use Illuminate\Support\Facades\DB;

class SchedulerHealthController extends Controller
{
    public function index()
    {
        $recent = TaskRun::latest('ran_at')->limit(50)->get();

        $summary = TaskRun::selectRaw("command, max(ran_at) as last_run, sum(status='failed') as failures, count(*) as runs")
            ->groupBy('command')->get();

        $failedJobs = DB::table('failed_jobs')->count();
        $pendingJobs = DB::table('jobs')->count();

        return view('admin.scheduler.index', compact('recent', 'summary', 'failedJobs', 'pendingJobs'));
    }
}
