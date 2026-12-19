<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Models\Admin;
use App\Models\Media;
use App\Services\Media\MediaLibraryUploader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class MediaController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('media.manage'), 403);

        $media = Media::query()->latest()->paginate(30);

        return view('admin.media.index', compact('media'));
    }

    public function store(UploadMediaRequest $request, MediaLibraryUploader $uploader): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $validated = $request->validated();
        $uploader->upload(
            $request->file('image'),
            $admin,
            $validated['alt_text'],
            $validated['credit'] ?? null,
            $validated['credit_url'] ?? null,
        );

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Image uploaded and converted to WebP.');
    }
}
