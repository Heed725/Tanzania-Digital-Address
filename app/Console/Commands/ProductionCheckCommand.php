<?php

namespace App\Console\Commands;

use App\Services\NidaIdentityProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductionCheckCommand extends Command
{
    protected $signature = 'app:production-check {--json}';

    protected $description = 'Safely inspect production readiness without printing secrets';

    public function handle(): int
    {
        $checks = [];
        $add = function ($name, $status, $message) use (&$checks) {
            $checks[] = compact('name', 'status', 'message');
        };
        $add('APP_KEY', config('app.key') ? 'PASS' : 'FAIL', config('app.key') ? 'configured' : 'missing');
        $add('APP_DEBUG', config('app.debug') ? 'FAIL' : 'PASS', config('app.debug') ? 'must be false in production' : 'disabled');
        $add('APP_URL', str_starts_with((string) config('app.url'), 'https://') ? 'PASS' : 'FAIL', 'must use HTTPS in production');
        $add('DATABASE', DB::getDriverName() === 'pgsql' ? 'PASS' : 'WARN', 'production recommendation: pgsql + PostGIS');
        $driver = config('sms.driver');
        $add('SMS', $driver === 'log' ? 'FAIL' : 'PASS', $driver === 'log' ? 'log driver is not production-safe' : 'non-log driver selected');
        $add('QUEUE', config('queue.default') === 'sync' ? 'FAIL' : 'PASS', config('queue.default'));
        $add('CACHE', config('cache.default') === 'array' ? 'WARN' : 'PASS', config('cache.default'));
        $add('NIDA', app(NidaIdentityProvider::class)->isConfigured() ? 'PASS' : 'WARN', 'optional provider is inactive until authorized configuration exists');
        foreach (['verification-evidence', 'identity-evidence'] as $dir) {
            $path = storage_path('app/private/'.$dir);
            $add('PRIVATE_STORAGE:'.$dir, is_dir($path) && is_writable($path) ? 'PASS' : 'WARN', 'private writable directory');
        }if ($this->option('json')) {
            $this->line(json_encode($checks));
        } else {
            foreach ($checks as $c) {
                $this->line("[{$c['status']}] {$c['name']}: {$c['message']}");
            }
        }

return collect($checks)->contains(fn ($c) => $c['status'] === 'FAIL') ? self::FAILURE : self::SUCCESS;
    }
}
