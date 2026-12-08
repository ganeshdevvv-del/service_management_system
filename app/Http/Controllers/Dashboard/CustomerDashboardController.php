<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerDashboardController
{
    /**
     * Show the customer dashboard with ticket and service job summaries.
     */
    public function index(Request $request): View
    {
        $customerId = $request->user()->id;

        $totalTickets = Ticket::where('customer_id', $customerId)->count();
        $openTickets = Ticket::where('customer_id', $customerId)
            ->whereIn('status', ['open', 'in_progress'])
            ->count();
        $resolvedTickets = Ticket::where('customer_id', $customerId)
            ->whereIn('status', ['resolved', 'closed'])
            ->count();

        $activeJobsCount = Job::where('customer_id', $customerId)
            ->where(function (Builder $query): void {
                $query->whereNull('status')
                    ->orWhereHas('jobStatus', function (Builder $statusQuery): void {
                        $statusQuery->whereRaw('LOWER(title) != ?', ['completed']);
                    });
            })
            ->count();

        $recentTickets = Ticket::where('customer_id', $customerId)
            ->with('job:id,job_id,title')
            ->latest()
            ->limit(5)
            ->get();

        $recentJobs = Job::where('customer_id', $customerId)
            ->with(['employee:id,name', 'jobStatus:id,title'])
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.customer.index', [
            'totalTickets' => $totalTickets,
            'openTickets' => $openTickets,
            'resolvedTickets' => $resolvedTickets,
            'activeJobsCount' => $activeJobsCount,
            'recentTickets' => $recentTickets,
            'recentJobs' => $recentJobs,
        ]);
    }

    /**
     * List the authenticated customer's ticket requests with optional filters.
     */
    public function tickets(Request $request): View
    {
        $customerId = $request->user()->id;

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUS_LABELS))],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
        ]);

        $statusFilter = $validated['status'] ?? null;
        $priorityFilter = $validated['priority'] ?? null;

        $ticketsQuery = Ticket::where('customer_id', $customerId)
            ->with('job:id,job_id,title');

        if ($statusFilter !== null) {
            $ticketsQuery->where('status', $statusFilter);
        }

        if ($priorityFilter !== null) {
            $ticketsQuery->where('priority', $priorityFilter);
        }

        $statusCounts = Ticket::where('customer_id', $customerId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('dashboard.customer.tickets.index', [
            'tickets' => $ticketsQuery->latest()->paginate(10)->withQueryString(),
            'statusFilter' => $statusFilter,
            'priorityFilter' => $priorityFilter,
            'statusCounts' => $statusCounts,
            'totalTicketsCount' => $statusCounts->sum(),
        ]);
    }

    /**
     * Show the form for submitting a new ticket request.
     */
    public function createTicket(Request $request): View
    {
        $customerJobs = Job::where('customer_id', $request->user()->id)
            ->latest()
            ->get(['id', 'job_id', 'title']);

        return view('dashboard.customer.tickets.create', [
            'customerJobs' => $customerJobs,
            'selectedJobId' => $request->integer('job_id') ?: null,
        ]);
    }

    /**
     * Validate and store a newly submitted customer ticket request.
     */
    public function storeTicket(Request $request): RedirectResponse
    {
        $customerId = $request->user()->id;

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'job_id' => [
                'nullable',
                'integer',
                Rule::exists('jobs', 'id')->where('customer_id', $customerId),
            ],
        ]);

        $ticket = Ticket::create([
            'ticket_number' => Ticket::generateTicketNumber(),
            'customer_id' => $customerId,
            'job_id' => $validated['job_id'] ?? null,
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => 'open',
        ]);

        ActivityLog::create([
            'user_id' => $customerId,
            'action' => "Submitted ticket {$ticket->ticket_number}: {$ticket->subject}",
        ]);

        return redirect()
            ->route('customer.tickets.index')
            ->with('success', "Ticket {$ticket->ticket_number} submitted successfully.");
    }

    /**
     * Display the details of a single ticket owned by the customer.
     */
    public function showTicket(Request $request, Ticket $ticket): View
    {
        $this->ensureCustomerOwnsTicket($request, $ticket);

        $ticket->load(['job.jobStatus', 'job.employee:id,name']);

        return view('dashboard.customer.tickets.show', [
            'ticket' => $ticket,
        ]);
    }

    /**
     * Close an existing ticket owned by the customer.
     */
    public function closeTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ensureCustomerOwnsTicket($request, $ticket);

        if ($ticket->isClosed()) {
            return back()->with('success', 'This ticket is already closed.');
        }

        $ticket->update(['status' => 'closed']);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => "Closed ticket {$ticket->ticket_number}",
        ]);

        return redirect()
            ->route('customer.tickets.show', $ticket)
            ->with('success', 'Ticket closed successfully.');
    }

    /**
     * Abort with 403 if the ticket does not belong to the authenticated customer.
     */
    private function ensureCustomerOwnsTicket(Request $request, Ticket $ticket): void
    {
        abort_if($ticket->customer_id !== $request->user()->id, 403);
    }
}
