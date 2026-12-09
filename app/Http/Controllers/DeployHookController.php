<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Dipanggil GitHub Actions setelah upload FTP selesai (hosting tanpa SSH).
 * Menjalankan migrasi & cache. Dilindungi DEPLOY_HOOK_KEY di .env server.
 */
class DeployHookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = (string) config('app.deploy_hook_key');
        if ($key === '' || strlen($key) < 32 || ! hash_equals($key, (string) $request->header('X-Deploy-Key'))) {
            abort(404);
        }

        $output = [];
        foreach ([
            ['migrate', ['--force' => true]],
            ['db:seed', ['--force' => true]],
            ['optimize:clear', []],
            ['config:cache', []],
            ['route:cache', []],
            ['view:cache', []],
        ] as [$command, $args]) {
            Artisan::call($command, $args);
            // Output seeder tidak dikirim balik karena bisa memuat PIN admin awal.
            $output[$command] = $command === 'db:seed' ? 'done' : trim(Artisan::output());
        }

        Log::info('Deploy hook dijalankan', ['ip' => $request->ip()]);

        return response()->json(['ok' => true, 'output' => $output]);
    }
}
