<?php

namespace App\Http\Controllers;

use App\Models\WorkAssignment;
use App\Support\ListExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class WorkStatusController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:work-status,view')->only(['index', 'show']);
        $this->middleware('permission:work-status,update')->only(['update']);
    }

    public function index(Request $request): View|Response
    {
        $query = WorkAssignment::when($request->filled('technician_id'), fn ($q) => $q->where('technician_id', $request->integer('technician_id')))
            ->with(['serviceRequest.customer', 'serviceRequest.machine', 'technician'])->when($request->status, fn ($q, $status) => $q->where('status', $status))->latest('scheduled_date');

        if ($request->filled('export')) {
            return ListExport::assignments($query, $request->query('export'), 'Work Status');
        }

        $records = $query->paginate(15)->withQueryString();

        return view('work-status.index', compact('records'));
    }

    public function show(WorkAssignment $assignment): View
    {
        return view('work-status.show', ['assignment' => $assignment->load(['serviceRequest.customer', 'serviceRequest.machine', 'technician', 'statusHistories.changedBy', 'statusHistories.changedByTechnician'])]);
    }

    public function update(Request $request, WorkAssignment $assignment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'cancelled'])], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $old = $assignment->status;
        $assignment->update(['status' => $data['status']]);
        if ($old !== $data['status'] || filled($data['remarks'] ?? null)) {
            $assignment->statusHistories()->create(['from_status' => $old, 'to_status' => $data['status'], 'remarks' => $data['remarks'] ?? null, 'changed_by' => $request->user()->id]);
        }
        if ($data['status'] === 'completed' && ! $assignment->serviceRequest->workAssignments()->where('status', '!=', 'completed')->exists()) {
            $assignment->serviceRequest->update(['status' => 'completed']);
        } elseif ($data['status'] === 'in_progress') {
            $assignment->serviceRequest->update(['status' => 'in_progress']);
        }

        return back()->with('success', 'Work status updated.');
    }
}
