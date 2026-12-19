<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin && $admin->hasPermission('media.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,heic,heif,avif,tif,tiff,bmp,svg',
                'extensions:jpg,jpeg,png,gif,webp,heic,heif,avif,tif,tiff,bmp,svg',
            ],
            'alt_text' => ['required', 'string', 'max:255'],
            'credit' => ['nullable', 'string', 'max:255'],
            'credit_url' => ['nullable', 'url:https', 'max:2048'],
        ];
    }
}
