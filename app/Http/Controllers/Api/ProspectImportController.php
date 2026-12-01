<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Prospecting\ProspectImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Entrada del agente extractor (Antigravity): POST /api/prospectos con Authorization: Bearer <token>. */
class ProspectImportController extends Controller
{
    public function store(Request $request, ProspectImporter $importer): JsonResponse
    {
        $token = (string) config('aisy.prospecting.import_token');
        abort_if($token === '' || !hash_equals($token, (string) $request->bearerToken()), 401);

        return response()->json($importer->import($request->all()));
    }
}
