<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkAssignmentRequest;
use App\Models\JobPart;
use App\Models\ServiceRequest;
use App\Models\Technician;
use App\Models\WorkAssignment;
use App\Notifications\JobAssigned;
use App\Support\ListExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WorkAssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:assignments,view')->only(['index', 'show']);
        $this->middleware('permission:assignments,create')->only(['create', 'store']);
        $this->middleware('permission:assignments,update')->only(['edit', 'update']);
        $this->middleware('permission:assignments,delete')->only(['destroy']);
    }

    public function index(Request $request): View|Response
    {
        $query = WorkAssignment::when($request->filled('technician_id'), fn ($q) => $q->where('technician_id', $request->integer('technician_id')))
            ->with(['serviceRequest.customer', 'serviceRequest.machine', 'technician', 'skill'])
            ->when($request->search, fn ($query, $search) => $query->where(fn ($query) => $query->where('assignment_code', 'like', "%{$search}%")->orWhereHas('technician', fn ($q) => $q->where('name', 'like', "%{$search}%"))->orWhereHas('serviceRequest', fn ($q) => $q->where('request_code', 'like', "%{$search}%"))))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('scheduled_date')->orderByDesc('start_time');

        if ($request->filled('export')) {
            return ListExport::assignments($query, $request->query('export'), 'Work Assignments');
        }

        $records = $query->paginate(15)->withQueryString();

        return view('work-assignments.index', compact('records'));
    }

    public function create(): View
    {
        return $this->form(new WorkAssignment);
    }

    public function store(WorkAssignmentRequest $request): RedirectResponse
    {
        $serviceRequest = ServiceRequest::findOrFail($request->integer('service_request_id'));
        $assignment = WorkAssignment::create($request->validated() + ['priority' => $serviceRequest->priority, 'assigned_by' => $request->user()->id]);
        $serviceRequest->update(['status' => $assignment->status]);
        $assignment->statusHistories()->create(['to_status' => $assignment->status, 'remarks' => 'Work assignment created.', 'changed_by' => $request->user()->id]);

        try {
            $assignment->technician->notify(new JobAssigned($assignment));
        } catch (Throwable $e) {
            Log::error('JobAssigned notification failed: '.$e->getMessage());
        }

        return to_route('assignments.index')->with('success', 'Work assigned successfully.');
    }

    public function show(WorkAssignment $assignment): View
    {
        return view('work-assignments.show', ['assignment' => $assignment->load(['serviceRequest.customer', 'serviceRequest.machine', 'technician.skills', 'skill', 'assigner'])]);
    }

    public function edit(WorkAssignment $assignment): View
    {
        return $this->form($assignment);
    }

    public function update(WorkAssignmentRequest $request, WorkAssignment $assignment): RedirectResponse
    {
        $oldStatus = $assignment->status;
        $serviceRequest = ServiceRequest::findOrFail($request->integer('service_request_id'));
        $assignment->update($request->validated() + ['priority' => $serviceRequest->priority]);
        $serviceRequest->update(['status' => $assignment->status]);
        if ($oldStatus !== $assignment->status) {
            $assignment->statusHistories()->create(['from_status' => $oldStatus, 'to_status' => $assignment->status, 'remarks' => 'Status changed while editing assignment.', 'changed_by' => $request->user()->id]);
        }

        return to_route('assignments.index')->with('success', 'Work assignment updated.');
    }

    public function destroy(WorkAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return back()->with('success', 'Work assignment deleted.');
    }

    public function jobCard(Request $request, WorkAssignment $assignment): Response
    {
        $this->authorizeDocumentView($request);
        $assignment->load(['serviceRequest.customer', 'serviceRequest.machine', 'serviceRequest.amcPlans', 'technician', 'statusHistories.changedBy', 'statusHistories.changedByTechnician']);
        $jobParts = JobPart::where('work_assignment_id', $assignment->id)->with('part')->get();
        $logo = $this->dataUri(public_path('images/fieldservice-logo.png'), 'image/png');

        $pdf = Pdf::loadView('work-assignments.job-card', compact('assignment', 'jobParts', 'logo'))->setPaper('a4', 'portrait');
        $filename = $assignment->assignment_code.'-job-card.pdf';

        return $request->boolean('view') ? $pdf->stream($filename) : $pdf->download($filename);
    }

    public function bill(Request $request, WorkAssignment $assignment): Response
    {
        $this->authorizeDocumentView($request);
        abort_unless($assignment->status === 'completed', 404);
        $assignment->load(['serviceRequest.customer', 'serviceRequest.machine', 'serviceRequest.amcPlans', 'technician', 'statusHistories', 'jobParts.part']);
        $logo = $this->dataUri(public_path('images/fieldservice-logo.png'), 'image/png');
        $pdf = Pdf::loadView('work-assignments.bill', compact('assignment', 'logo'))->setPaper('a4', 'portrait');
        $filename = $assignment->assignment_code.'-bill.pdf';

        return $request->boolean('view') ? $pdf->stream($filename) : $pdf->download($filename);
    }

    private function dataUri(string $path, string $mime): string
    {
        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    private function authorizeDocumentView(Request $request): void
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin') || $request->user()->hasPermission('assignments.view'), 403);
    }

    private function form(WorkAssignment $assignment): View
    {
        return view('work-assignments.form', [
            'assignment' => $assignment,
            'requests' => ServiceRequest::with(['customer', 'machine'])
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where(function ($query) use ($assignment): void {
                    $query->whereDoesntHave('workAssignments', fn ($q) => $q->where('status', '!=', 'cancelled'));
                    if ($assignment->exists) {
                        $query->orWhere('id', $assignment->service_request_id);
                    }
                })
                ->latest()->get(),
            'technicians' => Technician::with('skills')->where('status', 'active')->orderBy('name')->get(),
        ]);
    }
}
