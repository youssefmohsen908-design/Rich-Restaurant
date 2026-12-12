<?php

namespace Tests\Unit;

use Tests\TestCase;

/** The backup / restore / deploy shell scripts: valid syntax, and the .env reader must not die on an optional missing variable. */
class DeployScriptsTest extends TestCase
{
    private function deployDir(): string
    {
        $dir = realpath(base_path('../deploy'));
        if ($dir === false || ! is_dir($dir)) {
            $this->markTestSkipped('deploy/ is not part of this checkout.');
        }
        if (trim((string) shell_exec('command -v bash')) === '') {
            $this->markTestSkipped('bash is not available.');
        }

        return $dir;
    }

    public function test_every_shell_script_has_valid_syntax(): void
    {
        $dir = $this->deployDir();
        $scripts = glob($dir . '/*.sh');
        $this->assertNotEmpty($scripts);

        foreach ($scripts as $script) {
            exec('bash -n ' . escapeshellarg($script) . ' 2>&1', $output, $code);
            $this->assertSame(0, $code, basename($script) . ': ' . implode("\n", $output));
            $output = [];
        }
    }

    public function test_backup_and_restore_read_an_env_file_that_has_no_db_host_or_port(): void
    {
        $dir = $this->deployDir();
        $env = tempnam(sys_get_temp_dir(), 'rich-env');
        file_put_contents($env, "DB_DATABASE=rich\nDB_USERNAME=rich\nDB_PASSWORD=\"s3cret\"\n");

        foreach (['backup.sh', 'restore.sh'] as $script) {
            $this->assertSame(1, preg_match('/^getenv\(\).*$/m', (string) file_get_contents("{$dir}/{$script}"), $match), "{$script} has no getenv()");

            $run = fn (string $variable) => $this->runBash("set -euo pipefail; ENV_FILE=" . escapeshellarg($env) . "; {$match[0]}\nVALUE=\"\$(getenv {$variable})\"; echo \"[\${VALUE}]\"");

            $this->assertSame([0, '[s3cret]'], $run('DB_PASSWORD'), "{$script}: a quoted value must be unquoted");
            $this->assertSame([0, '[]'], $run('DB_HOST'), "{$script}: a missing optional variable must give an empty value, not stop the script");
        }

        unlink($env);
    }

    /** @return array{0:int,1:string} */
    private function runBash(string $code): array
    {
        exec('bash -c ' . escapeshellarg($code) . ' 2>&1', $output, $exit);

        return [$exit, trim(implode("\n", $output))];
    }
}
