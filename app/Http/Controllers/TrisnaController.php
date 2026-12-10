<?php

namespace App\Http\Controllers;

use App\Services\TrisnaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrisnaController extends Controller
{
    public function __construct(private readonly TrisnaService $trisna) {}

    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['nullable', 'array', 'max:16'],
            'history.*.role' => ['required', 'in:user,model'],
            'history.*.text' => ['required', 'string', 'max:4000'],
        ]);

        return response()->json($this->trisna->ask($request->user(), trim($data['message']), $data['history'] ?? []));
    }
}
