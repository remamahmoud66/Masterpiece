<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Search;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120', 'role' => 'nullable|in:customer,admin']);

        $query = User::withCount(['orders' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['orders as spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total')
            ->withMax('orders as last_order', 'created_at');

        if ($request->filled('search')) {
            $term = Search::contains($request->input('search'));
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }
        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->orderByDesc('spent')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'city' => $u->city,
            'role' => $u->role,
            'status' => $u->status,
            'google' => (bool) $u->google_id,
            'orders' => $u->orders_count,
            'spent' => round((float) $u->spent, 3),
            'last_order' => $u->last_order ? substr($u->last_order, 0, 10) : null,
            'joined' => $u->created_at->toDateString(),
        ]);

        return response()->json(['data' => $users]);
    }

    // Suspend / activate an account (an admin cannot suspend themself).
    public function update(Request $request, User $user)
    {
        $data = $request->validate(['status' => 'required|in:active,suspended']);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => __('You cannot change your own account here.')], 422);
        }
        // another admin is not suspended from this screen either (the list shows no switch for admins)
        if ($user->isAdmin()) {
            return response()->json(['message' => __('Admin accounts cannot be suspended here.')], 422);
        }

        $user->update($data);

        return response()->json(['message' => __('Account updated.'), 'status' => $user->status]);
    }
}
