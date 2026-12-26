<?php

use App\Services\BackupService;
use App\Services\OptionalAutomationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('masjid:backup-otomatis', function (OptionalAutomationService $automation, BackupService $backups) {
    try {
        $id = $automation->backup($backups);
        $this->info('Backup terverifikasi: '.$id);
    } catch (RuntimeException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Jalankan backup hanya setelah jadwal T-08 disetujui');

Artisan::command('masjid:pengingat-jumat', function (OptionalAutomationService $automation) {
    try {
        $this->info($automation->reminder() ? 'Pengingat internal Jumat tersedia.' : 'Pengingat tidak berlaku pada waktu atau konfigurasi ini.');
    } catch (RuntimeException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Tampilkan pengingat internal setelah cutoff resmi disetujui');

$automation = app(OptionalAutomationService::class);
if (config('optional_automation.backup_approved') && $automation->validTime(config('optional_automation.backup_time_wib'))) {
    Schedule::command('masjid:backup-otomatis')->dailyAt(config('optional_automation.backup_time_wib'))
        ->timezone('Asia/Jakarta')->withoutOverlapping();
}
if (config('optional_automation.reminder_approved') && $automation->validTime(config('optional_automation.reminder_time_wib'))) {
    Schedule::command('masjid:pengingat-jumat')->fridays()->at(config('optional_automation.reminder_time_wib'))
        ->timezone('Asia/Jakarta')->withoutOverlapping();
}
