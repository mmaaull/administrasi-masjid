<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BackupController extends Controller
{
    public function index(BackupService $backups)
    {
        return view('backup.index', ['readiness' => $backups->readiness(), 'backups' => $backups->all()]);
    }

    public function create(Request $request, BackupService $backups)
    {
        $this->reauthenticate($request, 'BUAT BACKUP');
        try {
            $result = $backups->create();
            $this->audit($request, 'backup_created', $result['id'], true);

            return back()->with('status', 'Backup privat berhasil dibuat dan checksum diverifikasi.');
        } catch (RuntimeException $exception) {
            $this->audit($request, 'backup_failed', null, false);

            return back()->with('error', $exception->getMessage());
        }
    }

    public function verify(Request $request, BackupService $backups, string $id)
    {
        $this->reauthenticate($request, 'PERIKSA ARSIP');
        try {
            $manifest = $backups->inspect($id);
            $this->audit($request, 'backup_verified', $id, true);

            return back()->with('status', 'Arsip valid. Dibuat '.$manifest['created_at_utc'].'; ukuran SQL '.$manifest['sql_size'].' byte. Restore aplikasi tetap dinonaktifkan.');
        } catch (RuntimeException $exception) {
            $this->audit($request, 'backup_verify_failed', $id, false);

            return back()->with('error', $exception->getMessage());
        }
    }

    public function preflight(Request $request, BackupService $backups)
    {
        $this->reauthenticate($request, 'PERIKSA ARSIP');
        $data = $request->validate(['archive' => ['required', 'file', 'max:102400']]);
        try {
            $manifest = $backups->inspectUploaded($data['archive']->getRealPath());
            $this->audit($request, 'restore_preflight', null, true);

            return back()->with('status', 'Arsip yang diunggah lolos pemeriksaan format dan checksum. Database sumber: '.$manifest['database'].'. Restore aplikasi tetap dinonaktifkan.');
        } catch (RuntimeException $exception) {
            $this->audit($request, 'restore_preflight_failed', null, false);

            return back()->with('error', $exception->getMessage());
        }
    }

    public function download(Request $request, BackupService $backups, string $id)
    {
        $this->reauthenticate($request, 'UNDUH BACKUP');
        try {
            $path = $backups->downloadPath($id);
            $this->audit($request, 'backup_downloaded', $id, true);

            return response()->download($path, $id, [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (RuntimeException $exception) {
            $this->audit($request, 'backup_download_failed', $id, false);

            return back()->with('error', $exception->getMessage());
        }
    }

    private function reauthenticate(Request $request, string $confirmation): void
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:72'],
            'confirmation' => ['required', 'string', 'max:30'],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Password administrator tidak sesuai.']);
        }
        if ($data['confirmation'] !== $confirmation) {
            throw ValidationException::withMessages(['confirmation' => 'Ketik '.$confirmation.' untuk melanjutkan.']);
        }
    }

    private function audit(Request $request, string $action, ?string $id, bool $success): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id, 'action' => $action,
            'auditable_type' => 'BackupArchive', 'auditable_id' => null,
            'old_values' => null, 'new_values' => json_encode(['id' => $id, 'success' => $success]),
            'description' => 'Operasi backup/restore diperiksa tanpa mencatat isi arsip atau kredensial.',
            'created_at' => now(),
        ]);
    }
}
