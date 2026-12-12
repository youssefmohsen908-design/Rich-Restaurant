<?php

namespace App\Jobs;

use App\Services\AccountMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class SendAccountMail implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public array $backoff = [20, 120];

    private string $idempotency;

    public function __construct(private string $email, private string $subject, private string $text)
    {
        $this->idempotency = (string) \Illuminate\Support\Str::uuid();
    }

    public function handle(AccountMail $mail): void
    {
        $mail->send($this->email, $this->subject, $this->text, $this->idempotency);
    }
}
