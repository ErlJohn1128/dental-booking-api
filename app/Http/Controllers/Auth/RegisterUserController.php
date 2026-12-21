<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->is_admin,
            403,
            'Unauthorized.'
        );

        $users = User::all();

        return response()->json($users, 200);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless(
            $request->user()->id === $user->id || $request->user()?->is_admin,
            403,
            'Unauthorized.'
        );

        return response()->json($user, 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'confirm_email' => ['required', 'string', 'email', 'max:255', 'same:email'],
            'password' => ['required', 'string', Password::default()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $user,
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless(
            $request->user()->id === $user->id || $request->user()?->is_admin,
            403,
            'You can only update your own account.'
        );

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->id)],
            'password' => ['sometimes', 'string', Password::default()],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $user,
        ], 200);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless(
            $request->user()->id === $user->id || $request->user()?->is_admin,
            403,
            'You can only delete your own account.'
        );

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ], 200);
    }
}
