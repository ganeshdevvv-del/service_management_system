<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController
{
    public function index(): JsonResponse
    {
        return $this->notConfigured();
    }

    public function store(Request $request): JsonResponse
    {
        return $this->notConfigured();
    }

    public function show(string $ticket): JsonResponse
    {
        return $this->notConfigured();
    }

    public function update(Request $request, string $ticket): JsonResponse
    {
        return $this->notConfigured();
    }

    public function destroy(string $ticket): JsonResponse
    {
        return $this->notConfigured();
    }

    private function notConfigured(): JsonResponse
    {
        return response()->json([
            'message' => 'Ticket endpoints are unavailable because the tickets table has not been configured.',
        ], 501);
    }
}
