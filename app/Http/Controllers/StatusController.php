<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StatusController extends Controller
{
    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $statuses = [
            'pending', 'denied', 'approved', 'completed', 'cancelled',
        ];

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($statuses)],
        ]);

        $appointment->update($validated);

        return response()->json([
            'message' => 'Appointment status updated successfully!',
        ], 200);
    }

    public function show(Request $request): JsonResponse
    {
        $reference_code = $request->query('reference_code');

        $appointment = Appointment::where('reference_code', $reference_code)->firstOrFail();

        return response()->json([
            'message' => 'Appointment retrieved successfully!',
            'reference_code' => $appointment->reference_code,
            'status' => $appointment->status,
        ]);
    }
}
