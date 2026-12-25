<?php

namespace App\Http\Controllers;

use App\Models\BlockedDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlockedDateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'All blocked dates retrieved successfully',
            'data' => BlockedDate::all(),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', Rule::unique(BlockedDate::class, 'date')],
            'open_morning' => ['sometimes', 'boolean'],
            'open_afternoon' => ['sometimes', 'boolean'],
        ]);

        $openMorning = $validated['open_morning'] ?? false;
        $openAfternoon = $validated['open_afternoon'] ?? false;

        if ($openMorning && $openAfternoon) {
            return response()->json([
                'error' => 'Invalid date: both morning and afternoon cannot be open for a blocked date.',
            ], 422);
        }

        $data = BlockedDate::create($validated);

        return response()->json([
            'message' => 'Blocked date created successfully',
            'data' => $data,
        ], 201);
    }

    public function show(BlockedDate $blockedDate): JsonResponse
    {
        return response()->json([
            'message' => 'Blocked date retrieved successfully',
            'data' => $blockedDate,
        ], 200);
    }

    public function update(Request $request, BlockedDate $blockedDate): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', Rule::unique(BlockedDate::class, 'date')->ignore($blockedDate)],
            'open_morning' => ['sometimes', 'boolean'],
            'open_afternoon' => ['sometimes', 'boolean'],
        ]);

        $openMorning = $validated['open_morning'] ?? false;
        $openAfternoon = $validated['open_afternoon'] ?? false;

        if ($openMorning && $openAfternoon) {
            return response()->json([
                'error' => 'Invalid date: both morning and afternoon cannot be open for a blocked date.',
            ], 422);
        }

        $blockedDate->update($validated);

        return response()->json([
            'message' => 'Blocked date updated successfully',
            'data' => $blockedDate,
        ], 200);
    }

    public function destroy(BlockedDate $blockedDate): JsonResponse
    {
        $blockedDate->delete();

        return response()->json([
            'message' => 'Blocked date deleted.',
        ], 200);
    }
}
