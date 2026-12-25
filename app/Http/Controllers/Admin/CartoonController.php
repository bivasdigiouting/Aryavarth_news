<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Cartoon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CartoonController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $cartoons = Cartoon::query()
            ->orderByDesc('is_active')
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.cartoons.index', compact('cartoons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'short_story' => ['nullable', 'string', 'max:2000'],
        ]);

        $path = $request->file('image')->store('cartoons', 'public');

        DB::transaction(function () use ($validated, $path): void {
            Cartoon::query()->update(['is_active' => false]);
            Cartoon::create([
                'title' => $validated['title'] ?? null,
                'image_path' => $path,
                'short_story' => $validated['short_story'] ?? null,
                'is_active' => true,
                'posted_at' => now(),
            ]);
        });

        return redirect()->route('admin.cartoons.index')->with('status', "Today's cartoon published.");
    }

    public function repost(Cartoon $cartoon): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        DB::transaction(function () use ($cartoon): void {
            Cartoon::query()->update(['is_active' => false]);
            $cartoon->update([
                'is_active' => true,
                'posted_at' => now(),
            ]);
        });

        return redirect()->route('admin.cartoons.index')->with('status', 'Cartoon reposted as active.');
    }

    public function destroy(Cartoon $cartoon): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        if ($cartoon->image_path !== '' && Storage::disk('public')->exists($cartoon->image_path)) {
            Storage::disk('public')->delete($cartoon->image_path);
        }

        $cartoon->delete();

        return redirect()->route('admin.cartoons.index')->with('status', 'Cartoon deleted.');
    }
}
