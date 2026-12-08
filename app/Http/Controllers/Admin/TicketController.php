<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\JobStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketController
{
    /**
     * List all customer ticket requests for admins and managers.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUS_LABELS))],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
        ]);

        $statusFilter = $validated['status'] ?? null;
        $priorityFilter = $validated['priority'] ?? null;

        $ticketsQuery = Ticket::with(['customer:id,name,email', 'job:id,job_id,title']);

        if ($statusFilter !== null) {
            $ticketsQuery->where('status', $statusFilter);
        }

        if ($priorityFilter !== null) {
            $ticketsQuery->where('priority', $priorityFilter);
        }

        $statusCounts = Ticket::selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('tickets.index', [
            'tickets' => $ticketsQuery->latest()->paginate(10)->withQueryString(),
            'statusFilter' => $statusFilter,
            'priorityFilter' => $priorityFilter,
            'statusCounts' => $statusCounts,
            'totalTicketsCount' => $statusCounts->sum(),
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Show a customer ticket request and its linked service job, if any.
     */
    public function show(Request $request, Ticket $ticket): View
    {
        $ticket->load([
            'customer:id,name,email,phone',
            'job.jobStatus:id,title',
            'job.employee:id,name',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Update the status of a requested ticket.
     */
    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::STATUS_LABELS))],
        ]);

        $ticket->update(['status' => $validated['status']]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => "Updated ticket {$ticket->ticket_number} status to {$ticket->statusLabel()}",
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Ticket status updated successfully.');
    }

    /**
     * Show the form to create a service job from a customer ticket request.
     */
    public function createJob(Request $request, Ticket $ticket): View|RedirectResponse
    {
        if ($ticket->job_id !== null) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->withErrors(['job' => 'A job is already linked to this ticket.']);
        }

        $ticket->load('customer:id,name,email');

        return view('tickets.create-job', [
            'ticket' => $ticket,
            'jobId' => Job::generateJobId(),
            'employees' => $this->activeEmployees(),
            'statuses' => JobStatus::orderBy('title')->get(['id', 'title']),
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Create a service job from the requested ticket and link them together.
     */
    public function storeJob(Request $request, Ticket $ticket): RedirectResponse
    {
        if ($ticket->job_id !== null) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->withErrors(['job' => 'A job is already linked to this ticket.']);
        }

        $employeeRoleId = Role::whereRaw('LOWER(name) = ?', ['employee'])->value('id');

        $validated = $request->validate([
            'job_id' => ['required', 'string', 'max:150', Rule::unique('jobs', 'job_id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role_id', $employeeRoleId),
            ],
            'status' => ['nullable', 'integer', Rule::exists('job_status', 'id')],
        ]);

        $job = DB::transaction(function () use ($request, $ticket, $validated): Job {
            $statusId = $validated['status'] ?? $this->defaultJobStatusId(! empty($validated['employee_id']));

            $job = Job::create([
                'job_id' => $validated['job_id'],
                'customer_id' => $ticket->customer_id,
                'employee_id' => $validated['employee_id'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'status' => $statusId,
            ]);

            $ticket->update([
                'job_id' => $job->id,
                'status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => "Created job {$job->job_id} for ticket {$ticket->ticket_number}",
            ]);

            return $job;
        });

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Job {$job->job_id} created and linked to ticket {$ticket->ticket_number}.");
    }

    /**
     * Resolve the sidebar links matching the current user's role.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sidebarLinks(Request $request): array
    {
        $isManager = strtolower(trim($request->user()?->role?->name ?? '')) === 'manager';

        return config($isManager ? 'sidebars.manager' : 'sidebars.admin');
    }

    /**
     * Fetch active employees available for job assignment.
     *
     * @return Collection<int, User>
     */
    private function activeEmployees(): Collection
    {
        return User::where('status', 1)
            ->whereHas('role', function (Builder $query): void {
                $query->whereRaw('LOWER(name) = ?', ['employee']);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Resolve a sensible default job status ID when none was explicitly selected.
     */
    private function defaultJobStatusId(bool $hasAssignedEmployee): ?int
    {
        $preferredTitles = $hasAssignedEmployee
            ? ['assigned', 'pending', 'new']
            : ['pending', 'new'];

        foreach ($preferredTitles as $title) {
            $statusId = JobStatus::whereRaw('LOWER(title) = ?', [$title])->value('id');

            if ($statusId !== null) {
                return (int) $statusId;
            }
        }

        return null;
    }
}
