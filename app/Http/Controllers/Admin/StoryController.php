<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Story;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoryController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $stories = Story::query()->orderByDesc('published_at')->orderByDesc('id')->paginate(20);

        return view('admin.stories.index', compact('stories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:50000'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx', 'max:20480'],
        ]);

        if (blank($validated['body'] ?? null) && ! $request->hasFile('file')) {
            return back()->withErrors(['body' => 'Please write a story or upload a PDF/PPT file.'])->withInput();
        }

        $filePath = null;
        $fileType = 'text';

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $ext = strtolower($uploaded->getClientOriginalExtension());
            $fileType = $ext === 'pdf' ? 'pdf' : 'ppt';
            $filePath = $uploaded->store('stories', 'public');
        }

        $baseSlug = Str::slug($validated['title']) ?: 'story';
        $slug = $baseSlug;
        $i = 1;
        while (Story::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        Story::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'summary' => $validated['summary'] ?? null,
            'body' => $validated['body'] ?? null,
            'file_path' => $filePath,
            'file_type' => $fileType,
            'is_published' => true,
            'published_at' => now(),
        ]);

        return redirect()->route('admin.stories.index')->with('status', 'Story published.');
    }

    public function destroy(Story $story): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        if ($story->file_path && Storage::disk('public')->exists($story->file_path)) {
            Storage::disk('public')->delete($story->file_path);
        }

        $story->delete();

        return redirect()->route('admin.stories.index')->with('status', 'Story deleted.');
    }
}
