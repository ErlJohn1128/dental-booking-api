<?php

namespace App\Http\Controllers;
use App\Models\Appointment;


use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class StatusController extends Controller
{
    public function update(Request $request, Appointment $appointment)
    {
        $statuses = [
            'pending', 'denied', 'approved', 'completed', 'cancelled'
        ];

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($statuses)]
        ]);

        $appointment->update($validated);

        return response()->json([
            'message' => 'Appointment status updated successfully!'
        ], 200);
    }

    public function show(Request $request)
    {   
        $reference_code = $request->query('reference_code');

        $appointment = Appointment::findOrFail('reference_code', $reference_code);

        return response()->json([
            'message' => 'Appointment retrieved successfully!',
            'reference_code' => $appointment->reference_code,
            'status' => $appointment->status
        ]);
    }
}
