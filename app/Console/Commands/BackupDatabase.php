<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup
        {--keep-days= : Jumlah hari file backup disimpan}
        {--path= : Direktori tujuan backup}
        {--mysqldump= : Path binary mysqldump}';

    protected $description = 'Backup database MySQL ke storage/app/backups dan hapus backup lama';

    public function handle(): int
    {
        $connection = config('database.connections.mysql');

        if (! $connection || ($connection['driver'] ?? 'mysql') !== 'mysql') {
            $this->error('Backup ini hanya mendukung koneksi MySQL.');

            return Command::FAILURE;
        }

        $database = $connection['database'] ?? null;

        if (! $database) {
            $this->error('Nama database tidak ditemukan pada config database.connections.mysql.');

            return Command::FAILURE;
        }

        $directory = $this->option('path') ?: config('backup.directory');
        $keepDays = (int) ($this->option('keep-days') ?: config('backup.keep_days', 14));
        $mysqldump = $this->option('mysqldump') ?: config('backup.mysqldump_path', 'mysqldump');

        File::ensureDirectoryExists($directory);

        $filename = sprintf('db-%s.sql', Carbon::now()->format('Ymd_His'));
        $target = rtrim($directory, '\\/') . DIRECTORY_SEPARATOR . $filename;

        $args = [
            $mysqldump,
            '--host=' . ($connection['host'] ?? '127.0.0.1'),
            '--port=' . ($connection['port'] ?? '3306'),
            '--user=' . ($connection['username'] ?? 'root'),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--result-file=' . $target,
            $database,
        ];

        $process = new Process($args);
        $process->setTimeout(3600);

        if (! empty($connection['password'])) {
            $process->setEnv(['MYSQL_PWD' => $connection['password']]);
        }

        $this->info("Menjalankan backup database {$database}...");

        try {
            $process->run();
        } catch (\Throwable $e) {
            $this->error('Gagal menjalankan mysqldump: ' . $e->getMessage());
            $this->line('Pastikan mysqldump terpasang atau set MYSQLDUMP_PATH di .env.');

            return Command::FAILURE;
        }

        if (! $process->isSuccessful()) {
            $this->error('mysqldump gagal: ' . trim($process->getErrorOutput() ?: $process->getOutput()));
            @unlink($target);

            return Command::FAILURE;
        }

        if (! File::exists($target) || File::size($target) === 0) {
            $this->error('File backup kosong atau tidak terbentuk.');
            @unlink($target);

            return Command::FAILURE;
        }

        $this->info(sprintf('Backup tersimpan: %s (%s)', $target, $this->humanSize(File::size($target))));

        $this->pruneOldBackups($directory, $keepDays);

        return Command::SUCCESS;
    }

    private function pruneOldBackups(string $directory, int $keepDays): void
    {
        if ($keepDays <= 0) {
            return;
        }

        $threshold = Carbon::now()->subDays($keepDays)->getTimestamp();
        $removed = 0;

        foreach (File::glob(rtrim($directory, '\\/') . DIRECTORY_SEPARATOR . 'db-*.sql') as $file) {
            if (File::lastModified($file) < $threshold) {
                File::delete($file);
                $removed++;
            }
        }

        if ($removed > 0) {
            $this->line("Menghapus {$removed} backup lama (> {$keepDays} hari).");
        }
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
