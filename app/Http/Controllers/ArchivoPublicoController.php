<?php

namespace App\Http\Controllers;

use App\Models\Archivo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchivoPublicoController extends Controller
{
    public function __invoke(Archivo $archivo): StreamedResponse
    {
        $disco = Storage::disk(config('filesystems.default'));

        abort_unless($disco->exists($archivo->path), 404);

        return $disco->response($archivo->path, $archivo->original_name, [
            'Content-Disposition' => 'inline; filename="'.$archivo->original_name.'"',
        ]);
    }
}
