<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    private const PURPOSES = [
        'consultation' => 30,
        'tooth extraction' => 60,
        'cleaning' => 45,
        'braces adjustment' => 30,
        'other' => 30,
    ];

    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'All appointments retrieved successfully',
            'data' => Appointment::all(),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_time' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20'],
            'contact_consent' => ['required', 'boolean'],
            'purpose' => ['required', 'string', Rule::in(array_keys(self::PURPOSES))],
            'concern' => ['nullable', 'string'],
        ]);

        $minutes = self::PURPOSES[$validated['purpose']];

        $startTime = Carbon::parse($validated['start_time']);
        $endTime = $startTime->copy()->addMinutes($minutes);

        $appointment = Appointment::create([
            'start_time' => $startTime,
            'end_time' => $endTime,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'contact_consent' => $validated['contact_consent'],
            'purpose' => $validated['purpose'],
            'concern' => $validated['concern'] ?? null,
        ]);

        return response()->json([
            'message' => 'Appointment created successfully!',
            'data' => $appointment,
        ], 201);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        return response()->json([
            'message' => 'Appointment retrieved successfully',
            'data' => $appointment,
        ], 200);
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $validated = $request->validate([
            'start_time' => ['sometimes', 'required', 'date'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'contact_consent' => ['sometimes', 'required', 'boolean'],
            'purpose' => ['sometimes', 'required', 'string', Rule::in(array_keys(self::PURPOSES))],
            'concern' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', 'string', Rule::in(['pending', 'confirmed', 'completed', 'cancelled'])],
        ]);

        // Recalculate end_time if start_time or purpose was changed
        if (isset($validated['start_time']) || isset($validated['purpose'])) {
            $startTime = Carbon::parse($validated['start_time'] ?? $appointment->start_time);
            $purpose = $validated['purpose'] ?? $appointment->purpose;

            $validated['start_time'] = $startTime;
            $validated['end_time'] = $startTime->copy()->addMinutes(self::PURPOSES[$purpose]);
        }

        $appointment->update($validated);

        return response()->json([
            'message' => 'Appointment updated successfully!',
            'data' => $appointment,
        ], 200);
    }

    public function destroy(Appointment $appointment): JsonResponse
    {
        $appointment->delete();

        return response()->json([
            'message' => 'Appointment deleted successfully',
        ], 200);
    }
}
