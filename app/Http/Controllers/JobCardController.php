<?php

namespace App\Http\Controllers;

use App\Models\WorkAssignment;
use App\Support\ListExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class JobCardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:job-cards,view')->only(['index']);
    }

    public function index(Request $request): View|Response
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : now()->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $query = WorkAssignment::when($request->filled('technician_id'), fn ($q) => $q->where('technician_id', $request->integer('technician_id')))
            ->with(['serviceRequest.customer', 'serviceRequest.machine', 'technician'])->whereBetween('scheduled_date', [$start, $start->copy()->endOfMonth()])->orderBy('scheduled_date')->orderBy('start_time');

        if ($request->filled('export')) {
            return ListExport::assignments($query, $request->query('export'), 'Job Cards '.$month);
        }

        $assignments = $query->get();

        return view('job-cards.index', ['month' => $month, 'start' => $start, 'assignments' => $assignments, 'byDate' => $assignments->groupBy(fn ($item) => $item->scheduled_date->format('Y-m-d'))]);
    }
}
