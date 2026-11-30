<?php

namespace App\Http\Controllers;

use App\Services\PublicQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicQueueController extends Controller
{
    public function __construct(
        protected PublicQueueService $publicQueueService
    ) {}

    /**
     * Menampilkan halaman papan antrean publik ruang tunggu tanpa login.
     */
    public function index(Request $request): View
    {
        $cabangId = $request->filled('cabang') ? (int) $request->query('cabang') : null;
        $poliId = $request->filled('poli') ? (int) $request->query('poli') : null;

        $board = $this->publicQueueService->getBoardData($cabangId, $poliId);

        return view('papan-antrean.index', [
            'board' => $board,
        ]);
    }

    /**
     * Endpoint JSON untuk pembaruan real-time (polling) papan antrean publik..
     */
    public function data(Request $request): JsonResponse
    {
        $cabangId = $request->filled('cabang') ? (int) $request->query('cabang') : null;
        $poliId = $request->filled('poli') ? (int) $request->query('poli') : null;

        return response()->json(
            $this->publicQueueService->getBoardData($cabangId, $poliId)
        );
    }
}
