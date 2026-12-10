<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MemberPhoto
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4000,max_height=4000'];

    public static function store(UploadedFile $file): string
    {
        $path = $file->store('member-photos', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat disimpan.']);
        }

        return $path;
    }

    public static function delete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }

    public static function response(Member $member)
    {
        $disk = Storage::disk('local');
        abort_unless($member->foto && $disk->exists($member->foto), 404);

        return $disk->response($member->foto, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
