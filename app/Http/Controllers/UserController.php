<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        return view('users.index');
    }

    public function datatable(Request $request): JsonResponse
    {
        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $searchValue = trim((string) $request->input('search.value', ''));

        $orderColumnIndex = (int) $request->input('order.0.column', 1);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $columns = [
            0 => 'id',
            1 => 'email',
            2 => 'name',
            3 => 'profile_photo_path',
            4 => 'created_at',
        ];
        $orderColumn = $columns[$orderColumnIndex] ?? 'id';

        $baseQuery = User::query();
        $filteredQuery = User::query();

        if ($searchValue !== '') {
            $filteredQuery->where(function ($query) use ($searchValue): void {
                $query
                    ->where('email', 'like', "%{$searchValue}%")
                    ->orWhere('name', 'like', "%{$searchValue}%");
            });
        }

        $recordsTotal = $baseQuery->count();
        $recordsFiltered = $filteredQuery->count();

        $users = $filteredQuery
            ->orderBy($orderColumn, $orderDirection)
            ->skip($start)
            ->take($length)
            ->get();

        $data = $users->map(function (User $user): array {
            return [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'photo_url' => $user->profile_photo_path ? asset('storage/'.$user->profile_photo_path) : null,
            ];
        })->toArray();

        return response()->json([
            'status' => 'success',
            'message' => 'Data user berhasil diambil.',
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Detail user berhasil diambil.',
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'photo_url' => $user->profile_photo_path ? asset('storage/'.$user->profile_photo_path) : null,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user = User::create([
            'email' => $validated['email'],
            'name' => $validated['name'],
            'password' => Hash::make($validated['password']),
            'profile_photo_path' => $photoPath,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'User berhasil dibuat.',
            'data' => [
                'id' => $user->id,
            ],
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'name' => $validated['name'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $payload['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user->update($payload);

        return response()->json([
            'status' => 'success',
            'message' => 'User berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
            ],
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User berhasil dihapus.',
            'data' => [],
        ]);
    }
}
