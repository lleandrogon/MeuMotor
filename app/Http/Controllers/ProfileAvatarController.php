<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileAvatarController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user->avatar_path, 404);

        return Storage::disk($user->avatar_disk ?: 'azure')->response(
            $user->avatar_path,
            null,
            ['Cache-Control' => 'private, max-age=300'],
            'inline',
        );
    }
}
