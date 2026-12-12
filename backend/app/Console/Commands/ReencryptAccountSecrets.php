<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ReencryptAccountSecrets extends Command
{
    protected $signature = 'rich:reencrypt-secrets {--check : Read only; check every row can be decrypted}';

    protected $description = 'Re-encrypt stored TOTP and Paymob credentials using the current APP_KEY';

    public function handle(): int
    {
        $check = $this->option('check');
        if (! $check && ! $this->confirm('Maintenance mode, verified backup, and APP_PREVIOUS_KEYS configured?')) {
            return self::FAILURE;
        }
        foreach ([[new User, 'totp_secret'], [new Order, 'paymob_client_secret']] as [$model, $column]) {
            $count = 0;
            $model->newQuery()->whereNotNull($column)->select(['id', $column])->chunkById(100, function ($models) use ($model, $column, $check, &$count): void {
                foreach ($models as $row) {
                    $old = $row->getRawOriginal($column);
                    $plaintext = Crypt::decryptString($old);
                    if (! $check) {
                        DB::table($model->getTable())->where('id', $row->id)->where($column, $old)->update([$column => Crypt::encryptString($plaintext)]);
                    }
                    $count++;
                }
            });
            $this->info($model->getTable() . ": {$count} rows " . ($check ? 'checked.' : 'processed.'));
        }
        return self::SUCCESS;
    }
}
