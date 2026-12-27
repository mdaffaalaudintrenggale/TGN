<?php

namespace App\Console\Commands;

use App\Support\FileCleanup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('uploads:purge')]
#[Description('Hapus berkas unggahan lama yang sudah melewati masa simpan 7 hari')]
class PurgeOldUploads extends Command
{
    public function handle(FileCleanup $fileCleanup): int
    {
        $deleted = $fileCleanup->purgeDue();
        $pending = $fileCleanup->pendingCount();

        $this->info($deleted.' berkas lama dihapus.');

        if ($pending > 0) {
            $this->line($pending.' berkas masih menunggu jadwal hapus.');
        }

        return self::SUCCESS;
    }
}
