<?php

namespace App\Console\Commands;

use App\Models\SyncNode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupCommand extends Command
{
    protected $signature = 'dwifi:backup {--keep=14 : Number of automatic backups to keep}';

    protected $description = 'Create a checksum-verified JSON snapshot of key business tables (runs nightly).';

    public function handle(): int
    {
        $nodeUuid = SyncNode::value('node_uuid') ?? (string) Str::uuid();
        $startedAt = now('UTC');
        $filename = 'backups/auto-' . $startedAt->format('Ymd-His') . '.json';

        $tables = ['businesses', 'locations', 'packages', 'package_profiles', 'voucher_batches', 'vouchers', 'subscriptions',
            'payments', 'payment_transactions', 'bank_transfers', 'manual_payments', 'voucher_sales', 'expenses',
            'cash_registers', 'cash_movements', 'customers', 'resellers', 'reseller_wallets', 'reseller_transactions', 'system_settings'];

        $snapshot = ['generated_at_utc' => $startedAt->toIso8601String(), 'node_uuid' => $nodeUuid, 'tables' => []];
        foreach ($tables as $table) {
            $snapshot['tables'][$table] = DB::table($table)->get();
        }
        // Never export secrets: voucher PIN ciphertext/hash are redacted from automatic snapshots.
        foreach ($snapshot['tables']['vouchers'] as $row) {
            unset($row->secret_ciphertext, $row->secret_hash);
        }

        $content = json_encode($snapshot, JSON_PRETTY_PRINT);
        Storage::disk('local')->put($filename, $content);

        DB::table('backup_logs')->insert([
            'node_uuid' => $nodeUuid,
            'backup_type' => 'AUTO_SNAPSHOT',
            'path' => $filename,
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
            'status' => 'COMPLETED',
            'started_at' => $startedAt,
            'completed_at' => now('UTC'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        // Retention: keep only the newest N automatic backups
        $old = DB::table('backup_logs')->where('backup_type', 'AUTO_SNAPSHOT')->orderByDesc('id')->skip((int) $this->option('keep'))->take(1000)->get();
        foreach ($old as $row) {
            Storage::disk('local')->delete($row->path);
            DB::table('backup_logs')->where('id', $row->id)->delete();
        }

        $this->info("Backup created: {$filename} (" . strlen($content) . ' bytes)');

        return self::SUCCESS;
    }
}
