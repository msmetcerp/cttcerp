<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackgroundQueueRunner
{
    public const PID_FILE = 'queue-worker.pid';

    public const ON_DEMAND_PID_FILE = 'queue-on-demand.pid';

    public static function resolvePhpCliBinary(): string
    {
        $candidates = [];

        if (defined('PHP_BINARY') && is_string(PHP_BINARY) && PHP_BINARY !== '') {
            $bin = strtolower(basename(PHP_BINARY));
            if (
                ! str_contains($bin, 'fpm')
                && ! str_contains($bin, 'httpd')
                && ! str_contains($bin, 'apache')
                && ! str_contains($bin, 'cgi')
            ) {
                $candidates[] = PHP_BINARY;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates[] = 'C:\\php84\\php.exe';
            $candidates[] = 'C:\\php\\php.exe';
        } else {
            $candidates[] = '/usr/bin/php8.4';
            $candidates[] = '/usr/bin/php8.3';
            $candidates[] = '/usr/local/bin/php';
            $candidates[] = '/usr/bin/php';
        }

        foreach ($candidates as $path) {
            if (@is_file($path)) {
                return $path;
            }
        }

        return 'php';
    }

    public static function canSpawnProcesses(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }

        $disabled = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', (string) ini_get('disable_functions'))
        );

        return ! in_array('exec', $disabled, true);
    }

    public static function canProcOpen(): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }

        $disabled = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', (string) ini_get('disable_functions'))
        );

        return ! in_array('proc_open', $disabled, true);
    }

    /**
     * Spawn a completely detached background queue worker process that keeps running
     * even after the interactive terminal or HTTP request ends.
     */
    public static function startDetachedWorker(bool $stopWhenEmpty = false, int $sleep = 3): ?int
    {
        $useProcOpenOnWindows = PHP_OS_FAMILY === 'Windows' && self::canProcOpen();
        if (! $useProcOpenOnWindows && ! self::canSpawnProcesses()) {
            return null;
        }

        if (! $stopWhenEmpty && ($existingPid = self::runningDaemonPid()) !== null) {
            return $existingPid;
        }

        $php = self::resolvePhpCliBinary();
        $artisan = base_path('artisan');
        $logOut = storage_path('logs/queue-worker.log');
        $logErr = storage_path('logs/queue-worker-error.log');
        @mkdir(dirname($logOut), 0775, true);
        @mkdir(storage_path('app'), 0775, true);

        $pidFile = storage_path('app/' . ($stopWhenEmpty ? self::ON_DEMAND_PID_FILE : self::PID_FILE));

        $workerArgs = [
            $artisan,
            'queue:work',
            'database',
            '--tries=2',
            '--timeout=300',
            '--sleep=' . max(1, $sleep),
            '--memory=512',
        ];

        if ($stopWhenEmpty) {
            $workerArgs[] = '--stop-when-empty';
        }

        $pid = null;

        if (PHP_OS_FAMILY === 'Windows') {
            $psArgList = implode(', ', array_map(
                static fn (string $arg): string => '\'"' . str_replace("'", "''", $arg) . '"\'',
                $workerArgs
            ));
            $psPhp = str_replace("'", "''", $php);
            $psWorkDir = str_replace("'", "''", base_path());
            $psOut = str_replace("'", "''", $logOut);
            $psErr = str_replace("'", "''", $logErr);
            $psPid = str_replace("'", "''", $pidFile);

            $script = "\$ProgressPreference = 'SilentlyContinue'; \$p = Start-Process -FilePath '{$psPhp}' -ArgumentList @({$psArgList}) -WorkingDirectory '{$psWorkDir}' -WindowStyle Hidden -RedirectStandardOutput '{$psOut}' -RedirectStandardError '{$psErr}' -PassThru; Set-Content -Path '{$psPid}' -Value \$p.Id";
            $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));

            // Use proc_open with NUL descriptors (no pipes) so the parent never hangs on inherited handles.
            @unlink($pidFile);
            $descriptors = [
                0 => ['file', 'NUL', 'r'],
                1 => ['file', 'NUL', 'w'],
                2 => ['file', 'NUL', 'w'],
            ];
            $pipes = [];
            $proc = @proc_open(
                'powershell -NoProfile -NonInteractive -EncodedCommand ' . $encoded,
                $descriptors,
                $pipes,
                base_path(),
                null,
                ['bypass_shell' => true]
            );
            $exitCode = is_resource($proc) ? proc_close($proc) : 1;

            if ($exitCode === 0 && is_file($pidFile)) {
                $raw = trim((string) @file_get_contents($pidFile));
                if (is_numeric($raw) && (int) $raw > 0) {
                    $pid = (int) $raw;
                }
            }
        } else {
            $cmd = 'nohup ' . escapeshellarg($php) . ' ' . implode(' ', array_map('escapeshellarg', $workerArgs))
                . ' >> ' . escapeshellarg($logOut) . ' 2>&1 < /dev/null & echo $!';

            $output = [];
            $exitCode = 1;
            @exec($cmd, $output, $exitCode);

            if ($exitCode === 0 && isset($output[0]) && is_numeric(trim($output[0]))) {
                $pid = (int) trim($output[0]);
                @file_put_contents($pidFile, (string) $pid);
            }
        }

        return $pid;
    }

    public static function runningDaemonPid(): ?int
    {
        return self::runningPidFromFile(self::PID_FILE);
    }

    public static function runningOnDemandPid(): ?int
    {
        return self::runningPidFromFile(self::ON_DEMAND_PID_FILE);
    }

    protected static function runningPidFromFile(string $fileName): ?int
    {
        $pidPath = storage_path('app/' . $fileName);
        if (! is_file($pidPath)) {
            return null;
        }

        $raw = trim((string) @file_get_contents($pidPath));
        if ($raw === '' || ! is_numeric($raw)) {
            @unlink($pidPath);

            return null;
        }

        $pid = (int) $raw;
        if ($pid <= 0 || ! self::isProcessRunning($pid)) {
            @unlink($pidPath);

            return null;
        }

        return $pid;
    }

    public static function stopDaemonWorker(): bool
    {
        $pid = self::runningDaemonPid();
        if ($pid === null) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            @exec('taskkill /PID ' . $pid . ' /F 2>NUL');
        } else {
            @exec('kill ' . $pid . ' 2>/dev/null');
        }

        @unlink(storage_path('app/' . self::PID_FILE));

        return true;
    }

    public static function isProcessRunning(int $pid): bool
    {
        if (! self::canSpawnProcesses()) {
            return false;
        }

        $output = [];
        $exitCode = 1;

        if (PHP_OS_FAMILY === 'Windows') {
            @exec('tasklist /FI "PID eq ' . $pid . '" /NH 2>NUL', $output, $exitCode);
            foreach ($output as $line) {
                if (preg_match('/\b' . $pid . '\b/', $line) === 1) {
                    return true;
                }
            }

            return false;
        }

        @exec('ps -p ' . $pid . ' -o pid= 2>/dev/null', $output, $exitCode);

        return $exitCode === 0 && trim(implode('', $output)) !== '';
    }

    /**
     * Automatically keep database-queued PDF export jobs moving even when no
     * manual terminal queue:work session is kept open.
     */
    public static function ensureQueueProcessed(): void
    {
        try {
            $now = time();
            $pendingJob = DB::table('jobs')
                ->whereNull('reserved_at')
                ->where('available_at', '<=', $now)
                ->orderBy('id')
                ->first(['id', 'available_at']);

            if (! $pendingJob) {
                return;
            }

            // If a daemon or active on-demand worker is already alive, let it handle the queue.
            if (self::runningDaemonPid() !== null || self::runningOnDemandPid() !== null) {
                return;
            }

            // Spawn one detached --stop-when-empty background worker at a time.
            $spawnLock = Cache::lock('background_queue_stop_when_empty', 10);
            if ($spawnLock->get()) {
                $pid = self::startDetachedWorker(stopWhenEmpty: true, sleep: 1);
                if ($pid !== null) {
                    return;
                }
            }

            // Fallback (e.g. if exec/spawn is disabled on shared hosting): process one queued job
            // per poll once it has waited >= 5s with no external worker claiming it.
            if (($now - (int) $pendingJob->available_at) >= 5) {
                $inlineLock = Cache::lock('background_queue_inline_tick', 30);
                if ($inlineLock->get()) {
                    try {
                        Artisan::call('queue:work', [
                            'connection' => 'database',
                            '--once' => true,
                            '--tries' => 2,
                        ]);
                    } finally {
                        $inlineLock->release();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Auto queue trigger failed: ' . $e->getMessage());
        }
    }
}
