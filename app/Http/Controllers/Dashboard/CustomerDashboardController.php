<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerDashboardController
{
    public function index(Request $request): View
    {
        $customerId = $request->user()->id;

        $tickets = Ticket::where('customer_id', $customerId);

        $totalTickets = (clone $tickets)->count();
        $resolvedTickets = (clone $tickets)->whereIn('status', ['resolved', 'closed'])->count();

        $activeJobsCount = Job::where('customer_id', $customerId)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereHas('jobStatus', function ($status) {
                        $status->whereRaw('LOWER(title) != ?', ['completed']);
                    });
            })->count();

        return view('dashboard.customer.index', compact(
            'totalTickets',
            'resolvedTickets',
            'activeJobsCount'
        ));
    }

    public function tickets(Request $request): View
    {
        $customerId = $request->user()->id;

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUS_LABELS))],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
        ]);

        $query = Ticket::where('customer_id', $customerId)
            ->with('job:id,job_id,title');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        return view('dashboard.customer.tickets.index', [
            'tickets' => $query->latest()->paginate(10)->withQueryString(),
            'statusFilter' => $filters['status'] ?? null,
            'priorityFilter' => $filters['priority'] ?? null,
        ]);
    }

    public function createTicket(Request $request): View
    {
        $customerJobs = Job::where('customer_id', $request->user()->id)
            ->latest()
            ->get(['id', 'job_id', 'title']);

        return view('dashboard.customer.tickets.create', [
            'customerJobs' => $customerJobs,
            'selectedJobId' => $request->input('job_id'),
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $customerId = $request->user()->id;

        $data = $request->validate([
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
            'job_id' => $data['job_id'] ?? null,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        ActivityLog::create([
            'user_id' => $customerId,
            'action' => "Submitted ticket {$ticket->ticket_number}: {$ticket->subject}",
        ]);

        return redirect()
            ->route('customer.tickets.index')
            ->with('success', 'Ticket submitted successfully.');
    }

    public function showTicket(Request $request, Ticket $ticket): View
    {
        abort_if($ticket->customer_id !== $request->user()->id, 403);

        $ticket->load([
            'job.jobStatus',
            'job.employee:id,name',
        ]);

        return view('dashboard.customer.tickets.show', compact('ticket'));
    }

    public function closeTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_if($ticket->customer_id !== $request->user()->id, 403);

        if ($ticket->isClosed()) {
            return back()->with('success', 'Ticket is already closed.');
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
}
