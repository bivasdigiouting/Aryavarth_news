<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReaderController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('readers.view'), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));
        $readers = User::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->select([
                'id',
                'name',
                'email',
                'email_verified_at',
                'is_active',
                'last_login_at',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.readers.index', [
            'readers' => $readers,
            'totalReaders' => User::query()->count(),
            'search' => $search,
        ]);
    }
}
