<?php

namespace App\Http\Controllers\Admin;

use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobController
{
    public function index(): JsonResponse
    {
        return response()->json(Job::query()->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => ['required', 'string', 'max:150', Rule::unique('jobs', 'job_id')],
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['sometimes', 'string', 'max:50'],
            'status' => ['nullable', 'integer', Rule::exists('job_status', 'id')],
        ]);

        return response()->json(Job::create($validated), 201);
    }

    public function show(Job $job): JsonResponse
    {
        return response()->json($job);
    }

    public function update(Request $request, jobs $job): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => ['sometimes', 'required', 'string', 'max:150', Rule::unique('jobs', 'job_id')->ignore($job->id)],
            'customer_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')],
            'employee_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'priority' => ['sometimes', 'string', 'max:50'],
            'status' => ['sometimes', 'nullable', 'integer', Rule::exists('job_status', 'id')],
        ]);

        $job->update($validated);

        return response()->json($job->refresh());
    }

    public function destroy(jobs $job): JsonResponse
    {
        $job->delete();

        return response()->json([], 204);
    }
}
