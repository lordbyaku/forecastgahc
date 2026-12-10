<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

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
            try {
                Artisan::call($command, $args);
            } catch (Throwable $e) {
                // Detail (bisa memuat nama database/user) hanya di storage/logs, bukan di log GitHub.
                Log::error('Deploy hook gagal di langkah '.$command, ['exception' => $e]);

                return response()->json([
                    'ok' => false,
                    'failed_step' => $command,
                    'error' => class_basename($e),
                    'output' => $output,
                ], 500);
            }
            // Output seeder tidak dikirim balik karena bisa memuat PIN admin awal.
            $output[$command] = $command === 'db:seed'
                ? (User::where('role', Role::Admin)->exists() ? 'done' : 'PERHATIAN: belum ada admin. Isi SEED_ADMIN_PIN (5 digit) di .env lalu deploy ulang.')
                : trim(Artisan::output());
        }

        Log::info('Deploy hook dijalankan', ['ip' => $request->ip()]);

        return response()->json(['ok' => true, 'output' => $output]);
    }
}
