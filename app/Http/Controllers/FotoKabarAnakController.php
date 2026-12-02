<?php

namespace App\Http\Controllers;

use App\Models\KabarAnak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FotoKabarAnakController extends Controller
{
    public function __invoke(Request $request, int $kabar): StreamedResponse
    {
        $foto = KabarAnak::query()->untukOrangTua($request->user())->findOrFail($kabar)->path_foto;
        $disk = Storage::disk('local');
        abort_unless($foto && $disk->exists($foto), 404);

        return $disk->response($foto, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
