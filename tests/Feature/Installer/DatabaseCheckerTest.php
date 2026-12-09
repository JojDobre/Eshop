<?php

namespace Tests\Feature\Installer;

use App\Core\Installer\DatabaseChecker;
use Tests\TestCase;

/**
 * Kontrola prístupu k databáze v inštalátore. Časť so skutočnou MySQL beží v CI (DB_CONNECTION=mysql).
 */
class DatabaseCheckerTest extends TestCase
{
    public function test_unreachable_server_gives_friendly_message(): void
    {
        $result = app(DatabaseChecker::class)->check(['host' => '127.0.0.1', 'port' => 1, 'database' => 'eshop', 'username' => 'root', 'password' => 'x']);

        $this->assertFalse($result->success);
        $this->assertSame(__('installer.database.error_host'), $result->error);
    }

    public function test_real_mysql_server_is_checked(): void
    {
        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Spúšťa sa iba so skutočnou MySQL (CI).');
        }

        $connection = config('database.connections.mysql');
        $config = ['host' => $connection['host'], 'port' => $connection['port'], 'database' => $connection['database'], 'username' => $connection['username'], 'password' => $connection['password']];
        $checker = app(DatabaseChecker::class);

        $ok = $checker->check($config);
        $this->assertTrue($ok->success);
        $this->assertNotSame('', (string) $ok->version);
        $this->assertFalse($checker->check([...$config, 'prefix' => 'neexistuje_'])->containsInstallation);

        $this->assertSame(__('installer.database.error_access'), $checker->check([...$config, 'password' => 'zle-heslo'])->error);
        $this->assertSame(__('installer.database.error_database'), $checker->check([...$config, 'database' => 'neexistuje_db'])->error);
    }
}
