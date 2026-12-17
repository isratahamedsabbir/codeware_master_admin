<?php

namespace App\Livewire\Admin\Advance;

use App\Support\AdminActivity;
use App\Support\DatabaseDumper;
use App\Support\GoogleDriveBackup;
use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use ZipArchive;

/**
 * Single "Backup" tool for the whole site — the separate Storage and Database
 * tools were merged into one, since a backup only makes sense as a complete
 * snapshot. Downloads a single zip containing both the SQL dump (under
 * database/) and everything under storage/app (uploaded media, generated files
 * and .env backups).
 */
class Backup extends Component
{
    public string $connectionName = '';

    public int $tableCount = 0;

    public string $dbSizeMb = '0';

    public int $fileCount = 0;

    public string $fileSizeMb = '0';

    public string $driveMessage = '';

    public bool $driveOk = false;

    public bool $driveConfigured = false;

    public function mount(): void
    {
        $this->driveConfigured = GoogleDriveBackup::isConfigured();
        $this->refreshStatus();
    }

    public function download(string $type = 'full')
    {
        abort_unless(in_array($type, ['full', 'database', 'files'], true), 404);

        [$path, $filename] = $this->build($type);

        AdminActivity::log('advance.backup.download', $this->label($type).' backup downloaded');

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /** Builds the same snapshot as download() and sends it to Google Drive instead. */
    public function uploadToDrive(string $type = 'full'): void
    {
        abort_unless(in_array($type, ['full', 'database', 'files'], true), 404);

        if (! GoogleDriveBackup::isConfigured()) {
            $this->driveMessage = 'Google Drive is not configured. Set GOOGLE_DRIVE_CLIENT_ID, GOOGLE_DRIVE_CLIENT_SECRET and GOOGLE_DRIVE_REFRESH_TOKEN in .env.';
            $this->driveOk = false;

            return;
        }

        set_time_limit(0);
        $path = null;

        try {
            [$path, $filename] = $this->build($type);
            GoogleDriveBackup::upload($path, $filename);

            AdminActivity::log('advance.backup.drive', $this->label($type).' backup uploaded to Google Drive');
            $this->driveMessage = $filename.' uploaded to Google Drive.';
            $this->driveOk = true;
        } catch (Throwable $e) {
            report($e);
            $this->driveMessage = 'Google Drive upload failed: '.$e->getMessage();
            $this->driveOk = false;
        } finally {
            if ($path) {
                @unlink($path);
            }
        }
    }

    protected function label(string $type): string
    {
        return match ($type) {
            'database' => 'Database',
            'files' => 'Files',
            default => 'Full',
        };
    }

    /** @return array{0: string, 1: string} absolute path and file name of the finished backup */
    protected function build(string $type): array
    {
        $stamp = now()->format('Y-m-d-His');

        if ($type === 'database') {
            $filename = 'database-backup-'.$stamp.'.sql';
            $dumpPath = storage_path('app/'.$filename);
            DatabaseDumper::dumpTo($dumpPath);

            return [$dumpPath, $filename];
        }

        $filename = ($type === 'files' ? 'files-backup-' : 'full-backup-').$stamp.'.zip';
        $zipPath = storage_path('app/'.$filename);

        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $dumpPath = null;

        if ($type === 'full') {
            $dumpPath = sys_get_temp_dir().'/codeware-database-'.$stamp.'.sql';
            DatabaseDumper::dumpTo($dumpPath);

            $zip->addEmptyDir('database');
            $zip->addFile($dumpPath, 'database/database-'.$stamp.'.sql');
        }

        $source = storage_path('app');

        foreach ($this->iterate($source) as $item) {
            $relative = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($source))), '/');

            // Never bundle backup archives/dumps, including leftovers from older versions.
            if (str_starts_with($relative, 'full-backup-')
                || str_starts_with($relative, 'files-backup-')
                || str_starts_with($relative, 'database-backup-')
                || str_starts_with($relative, 'storage-backup-')
                || str_starts_with($relative, 'database-')) {
                continue;
            }

            $item->isDir() ? $zip->addEmptyDir($relative) : $zip->addFile($item->getPathname(), $relative);
        }

        $zip->close();

        if ($dumpPath) {
            @unlink($dumpPath);
        }

        return [$zipPath, $filename];
    }

    protected function refreshStatus(): void
    {
        $this->refreshStorageStatus();
        $this->refreshDatabaseStatus();
    }

    protected function refreshStorageStatus(): void
    {
        $bytes = 0;
        $count = 0;

        foreach ($this->iterate(storage_path('app')) as $item) {
            if ($item->isFile()) {
                $bytes += $item->getSize();
                $count++;
            }
        }

        $this->fileCount = $count;
        $this->fileSizeMb = number_format($bytes / 1024 / 1024, 2);
    }

    protected function refreshDatabaseStatus(): void
    {
        $this->connectionName = config('database.connections.mysql.database');

        $this->tableCount = count(DB::select('SHOW TABLES'));

        $size = DB::selectOne(
            'SELECT SUM(data_length + index_length) AS bytes FROM information_schema.TABLES WHERE table_schema = ?',
            [$this->connectionName]
        );

        $this->dbSizeMb = number_format(($size->bytes ?? 0) / 1024 / 1024, 2);
    }

    protected function iterate(string $directory): RecursiveIteratorIterator
    {
        return new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
    }

    public function render()
    {
        return view('livewire.admin.advance.backup')->layout('layouts.admin', ['title' => 'Backup']);
    }
}
