<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Support\ListExport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ServiceReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:service-reports,view')->only(['index', 'show']);
    }

    public function index(Request $request): View|Response
    {
        $query = ServiceRequest::forTechnician($request->integer('technician_id'))
            ->with(['customer', 'machine'])->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('request_code', 'like', "%{$s}%")->orWhereHas('customer', fn ($c) => $c->where('customer_name', 'like', "%{$s}%"))))->latest();

        if ($request->filled('export')) {
            return ListExport::requests($query, $request->query('export'), 'Service Reports');
        }

        $records = $query->paginate(15)->withQueryString();

        return view('service-reports.index', compact('records'));
    }

    public function show(ServiceRequest $serviceRequest): View
    {
        return view('service-reports.show', ['serviceRequest' => $serviceRequest->load(['customer', 'machine', 'creator', 'amcPlans', 'workAssignments.technician', 'workAssignments.statusHistories.changedBy', 'workAssignments.statusHistories.changedByTechnician'])]);
    }
}
