<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupClinicDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:backup 
                            {--keep-days=7 : Jumlah hari retensi penyimpanan file backup}
                            {--filename= : Nama file kustom untuk backup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mencadangkan database klinik (SQLite / MySQL) ke penyimpanan lokal dengan rotasi retensi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $timestamp = now()->format('Y-m-d-His');
        $defaultConn = config('database.default');
        $driver = config("database.connections.{$defaultConn}.driver");

        $this->info("Memulai pencadangan database [Koneksi: {$defaultConn}, Driver: {$driver}]");

        $backupFilePath = null;
        $backupFileName = null;

        try {
            if ($driver === 'sqlite') {
                $dbPath = config("database.connections.{$defaultConn}.database");

                if (! File::exists($dbPath) && $dbPath !== ':memory:') {
                    $this->error("File database SQLite tidak ditemukan pada path: {$dbPath}");

                    return self::FAILURE;
                }

                $backupFileName = $this->option('filename') ?: "clinic-backup-sqlite-{$timestamp}.sqlite";
                $backupFilePath = $backupDir.DIRECTORY_SEPARATOR.$backupFileName;

                if ($dbPath === ':memory:') {
                    // For in-memory testing or dummy sqlite
                    File::put($backupFilePath, '-- SQLite In-Memory Database Backup Snapshot ('.$timestamp.')');
                } else {
                    File::copy($dbPath, $backupFilePath);
                }
            } else {
                // MySQL or generic SQL driver
                $backupFileName = $this->option('filename') ?: "clinic-backup-mysql-{$timestamp}.sql";
                $backupFilePath = $backupDir.DIRECTORY_SEPARATOR.$backupFileName;

                $this->exportSqlDump($backupFilePath);
            }

            $fileSize = File::exists($backupFilePath) ? File::size($backupFilePath) : 0;
            $formattedSize = $this->formatBytes($fileSize);

            $this->info("BERHASIL: File cadangan database dibuat di: {$backupFileName} ({$formattedSize})");

            // Record to Audit Logs
            AuditLog::create([
                'user_id' => null,
                'actor_name' => 'Scheduler Otomatisasi',
                'action' => 'Database Backup',
                'description' => "Pencadangan database otomatis berhasil disimpan ke file '{$backupFileName}' (Ukuran: {$formattedSize}).",
                'ip_address' => '127.0.0.1',
            ]);

            // Execute retention rotation
            $this->cleanOldBackups($backupDir, (int) $this->option('keep-days'));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal mencadangkan database: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Pure PHP SQL dump generator (works seamlessly on shared hosting without mysqldump binary).
     */
    protected function exportSqlDump(string $filePath): void
    {
        $handle = fopen($filePath, 'w');
        if (! $handle) {
            throw new \RuntimeException("Tidak dapat membuka file tujuan: {$filePath}");
        }

        fwrite($handle, "-- D'AEsthetic Clinic Database Backup Dump\n");
        fwrite($handle, '-- Tanggal Ekspor: '.now()->toDateTimeString()."\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = DB::select('SHOW TABLES');
        $dbName = DB::getDatabaseName();
        $tablePropName = "Tables_in_{$dbName}";

        foreach ($tables as $tableObj) {
            $tableName = $tableObj->$tablePropName ?? array_values((array) $tableObj)[0];

            // Get Create Table syntax
            $createTableObj = DB::select("SHOW CREATE TABLE `{$tableName}`");
            $createStatement = $createTableObj[0]->{'Create Table'} ?? null;

            if ($createStatement) {
                fwrite($handle, "-- Struktur tabel `{$tableName}`\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                fwrite($handle, $createStatement.";\n\n");

                // Dump table rows
                $rows = DB::table($tableName)->get();
                if ($rows->isNotEmpty()) {
                    fwrite($handle, "-- Data untuk tabel `{$tableName}`\n");
                    foreach ($rows as $row) {
                        $values = array_map(function ($val) {
                            if (is_null($val)) {
                                return 'NULL';
                            }

                            return "'".addslashes((string) $val)."'";
                        }, (array) $row);

                        $columnsList = implode('`, `', array_keys((array) $row));
                        $valuesList = implode(', ', $values);
                        fwrite($handle, "INSERT INTO `{$tableName}` (`{$columnsList}`) VALUES ({$valuesList});\n");
                    }
                    fwrite($handle, "\n");
                }
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    /**
     * Clean up backups older than the retention threshold.
     */
    protected function cleanOldBackups(string $backupDir, int $keepDays): void
    {
        $cutoff = Carbon::now()->subDays(max(1, $keepDays));
        $files = File::files($backupDir);
        $deletedCount = 0;

        foreach ($files as $file) {
            $modifiedTime = Carbon::createFromTimestamp($file->getMTime());
            if ($modifiedTime->isBefore($cutoff)) {
                File::delete($file->getPathname());
                $deletedCount++;
            }
        }

        if ($deletedCount > 0) {
            $this->line("Pembersihan rotasi: {$deletedCount} file backup lama (> {$keepDays} hari) telah dihapus.");
        }
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
