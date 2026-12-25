<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BlockedDate;

use Carbon\Carbon;
use Illuminate\Support\Str;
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
            'start_time' => ['required', 'date', 'after:now'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20'],
            'contact_consent' => ['required', 'boolean'],
            'purpose' => ['required', 'string', Rule::in(array_keys(self::PURPOSES))],
            'concern' => ['nullable', 'string', 'max:510'],
        ]);

        // Checkpoint 1: If the contact consert is false
        if (!$validated['contact_consent']) {
            return response()->json([
                'message' => 'Please agree to be contacted to continue'
            ], 422);
        }

        $minutes = self::PURPOSES[$validated['purpose']];

        $startTime = Carbon::parse($validated['start_time']);
        $endTime = $startTime->copy()->addMinutes($minutes);

        $date = $startTime->format('Y-m-d');
        $start = $startTime->format('H:i');
        $end = $endTime->format('H:i');

        // Checkpoint 2: If the contact consert is false
        if (BlockedDate::where('date', $date)->exists()) {
            return response()->json([
                'message' => 'The selected date is a day off',
            ], 422);
        }

        // Checkpoint 3: If the START time is outside operating hours (08:00 - 17:00)
        if ($start < '08:00' || $start > '16:30') {
            return response()->json([
                'message' => 'The selected time is beyond operating hours',
            ], 422);
        }

        // Checkpoint 4: If the START time is during lunch break (12:00 - 13:00)
        if ($start >= '12:00' && $start < '13:00') {
            return response()->json([
                'message' => 'The selected time is lunch break',
            ], 422);
        }

        // Checkpoint 5: If the appointment FINISHES during lunch break or after 17:00
        $overlapsLunch = $start < '12:00' && $end > '12:00';
        $pastClosing = $end > '17:00';

        if ($overlapsLunch || $pastClosing) {
            return response()->json([
                'message' => 'The purpose and selected time conflicts with the operating hours',
            ], 422);
        }

        // Generates reference_code
        do {
            $letters = substr(preg_replace('/[^A-Z]/', '', strtoupper(Str::random(20))), 0, 10);
            $referenceCode = now()->format('Y-m-d') . '-' . $letters;
        } while (Appointment::where('reference_code', $referenceCode)->exists());

        $appointment = Appointment::create([
            'start_time' => $startTime,
            'end_time' => $endTime,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'contact_consent' => $validated['contact_consent'],
            'purpose' => $validated['purpose'],
            'reference_code' => $referenceCode,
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
        $statuses = [
            'pending', 'denied', 'approved', 'completed', 'cancelled'
        ];

        $validated = $request->validate([
            'start_time' => ['sometimes', 'required', 'date'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:510'],
            'phone' => ['nullable', 'string', 'max:20'],
            'contact_consent' => ['sometimes', 'required', 'boolean'],
            'purpose' => ['sometimes', 'required', 'string', Rule::in(array_keys(self::PURPOSES))],
            'concern' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', 'string', Rule::in($statuses)],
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
