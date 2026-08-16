<?php

namespace App\Http\Controllers\dev;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class CommandController extends Controller
{
    public function clearCache(): JsonResponse
    {
        Artisan::call('optimize:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('config:clear');
        Artisan::call('view:clear');
        Artisan::call('event:clear');

        exec('composer clear-cache');

        return response()->json(['message' => 'Caches cleared successfully.']);
    }

    public function createSymlink(): JsonResponse
    {
        $symlinkPath = public_path('storage');

        if (file_exists($symlinkPath)) {
            File::delete($symlinkPath);
        }

        Artisan::call('storage:link');

        return response()->json(['message' => 'Symlink created successfully.']);
    }

    public function runMigrate(): JsonResponse
    {
        Artisan::call('migrate', ['--force' => true]);

        return response()->json([
            'success' => true,
            'output' => Artisan::output(),
            'message' => 'Migraci贸n ejecutada correctamente.'
        ]);
    }

    public function runMigrateReset(): \Illuminate\Http\JsonResponse
    {
        Artisan::call('migrate:reset', ['--force' => true]);

        return response()->json([
            'success' => true,
            'output' => Artisan::output(),
            'message' => 'Migraciones revertidas correctamente.'
        ]);
    }

    public function runNpmDev(): JsonResponse
    {
        $output = null;
        $resultCode = null;

        exec('npm run dev 2>&1', $output, $resultCode);

        return response()->json([
            'success' => $resultCode === 0,
            'output' => implode("\n", $output),
        ]);
    }

    public function runNpmBuild(): JsonResponse
    {
        $output = null;
        $resultCode = null;

        exec('npm run build 2>&1', $output, $resultCode);

        return response()->json([
            'success' => $resultCode === 0,
            'output' => implode("\n", $output),
        ]);
    }

    public function runNpmInstall(): JsonResponse
    {
        $output = null;
        $resultCode = null;

        exec('npm install 2>&1', $output, $resultCode);

        return response()->json([
            'success' => $resultCode === 0,
            'output' => implode("\n", $output),
        ]);
    }

    public function installVite(): JsonResponse
    {
        $output = [];
        $resultCode = 0;

        exec('npm install 2>&1', $output, $resultCode);
        if ($resultCode !== 0) {
            return response()->json([
                'success' => false,
                'step' => 'npm install',
                'output' => implode("\n", $output),
            ], 500);
        }

        exec('npm install --save-dev vite laravel-vite-plugin 2>&1', $output, $resultCode);
        if ($resultCode !== 0) {
            return response()->json([
                'success' => false,
                'step' => 'npm install vite',
                'output' => implode("\n", $output),
            ], 500);
        }

        $viteConfigPath = base_path('vite.config.js');
        if (!file_exists($viteConfigPath)) {
            $templatePath = resource_path('vite_config_template.js');
            if (!file_exists($templatePath)) {
                return response()->json([
                    'success' => false,
                    'step' => 'copiar vite.config.js',
                    'message' => 'El archivo de plantilla vite_config_template.js no existe.',
                ], 500);
            }

            file_put_contents($viteConfigPath, file_get_contents($templatePath));
        }

        return response()->json([
            'success' => true,
            'message' => 'Vite y dependencias instaladas correctamente.',
        ]);
    }
}
