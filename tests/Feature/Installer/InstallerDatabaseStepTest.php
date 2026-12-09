<?php

namespace Tests\Feature\Installer;

use App\Core\Installer\DatabaseChecker;
use App\Core\Installer\DatabaseCheckResult;
use App\Core\Installer\Installer;
use App\Core\Installer\Requirement;
use App\Core\Installer\RequirementsChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Krok inštalátora s databázou: overenie pripojenia, zápis do .env a upozornenie na existujúcu inštaláciu.
 */
class InstallerDatabaseStepTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['host' => 'db.hosting.sk', 'port' => 3307, 'database' => 'obchod', 'username' => 'obchod', 'password' => 'tajne', 'prefix' => 'es_'];

    private function hostingPasses(bool $passes): void
    {
        $this->app->instance(RequirementsChecker::class, new class(base_path(), $passes) extends RequirementsChecker
        {
            public function __construct(string $basePath, private readonly bool $passes)
            {
                parent::__construct($basePath);
            }

            public function check(): array
            {
                return [new Requirement('php', 'PHP', passed: $this->passes, current: '8.3')];
            }
        });
    }

    private function databaseAnswers(DatabaseCheckResult $result): void
    {
        $this->app->instance(DatabaseChecker::class, new class($result) extends DatabaseChecker
        {
            public function __construct(private readonly DatabaseCheckResult $result) {}

            public function check(array $config): DatabaseCheckResult
            {
                return $this->result;
            }
        });
    }

    public function test_database_form_is_shown_only_when_hosting_meets_requirements(): void
    {
        $this->hostingPasses(false);
        $this->get(route('install.database'))->assertRedirect(route('install.requirements'));

        $this->hostingPasses(true);
        $this->get(route('install.database'), ['Accept-Language' => 'sk'])->assertOk()->assertSee(__('installer.database.heading', [], 'sk'));
    }

    public function test_failed_connection_keeps_input_without_password(): void
    {
        $this->databaseAnswers(DatabaseCheckResult::failed('Nesprávne heslo'));

        $this->from(route('install.database'))->post(route('install.database.save'), self::INPUT)
            ->assertRedirect(route('install.database'))
            ->assertSessionHasErrors(['connection' => 'Nesprávne heslo'])
            ->assertSessionHasInput('host', 'db.hosting.sk')
            ->assertSessionMissing('_old_input.password');
        $this->assertFileDoesNotExist($this->tempPath.'/.env');
    }

    public function test_existing_installation_must_be_confirmed_then_env_is_written(): void
    {
        $this->databaseAnswers(new DatabaseCheckResult(success: true, version: '10.11.6-MariaDB', limitedSupport: false, containsInstallation: true));

        $this->from(route('install.database'))->post(route('install.database.save'), self::INPUT)
            ->assertRedirect(route('install.database'))
            ->assertSessionHas('confirm_existing', true)
            ->assertSessionHasErrors('connection');

        $this->post(route('install.database.save'), [...self::INPUT, 'confirm_existing' => '1'])
            ->assertRedirect(route('install.shop'))
            ->assertSessionHas('installer.database', ['version' => '10.11.6-MariaDB', 'limited' => false]);

        $env = (string) file_get_contents($this->tempPath.'/.env');
        foreach (['DB_CONNECTION=mysql', 'DB_HOST=db.hosting.sk', 'DB_PORT=3307', 'DB_DATABASE=obchod', 'DB_USERNAME=obchod', 'DB_PASSWORD=tajne', 'DB_PREFIX=es_'] as $line) {
            $this->assertStringContainsString($line, $env);
        }
    }

    public function test_shop_step_uses_browser_language_defaults_and_reports_install_failure(): void
    {
        $session = ['installer.database' => ['version' => '8.0.36', 'limited' => true], 'installer.locale' => 'cs'];
        $this->withSession($session)->get(route('install.shop'))->assertOk()->assertSee('value="CZK"', false);

        $this->mock(Installer::class)->shouldReceive('install')->andThrow(new RuntimeException('Tabuľka už existuje'));

        $this->withSession($session)->from(route('install.shop'))->post(route('install.run'), [
            'shop_name' => 'Obchod', 'contact_email' => 'info@obchod.sk', 'url' => 'https://obchod.sk', 'locale' => 'sk', 'currency' => 'EUR', 'country' => 'SK',
            'admin_name' => 'Admin', 'admin_email' => 'admin@obchod.sk', 'admin_password' => 'Heslo12345', 'admin_password_confirmation' => 'Heslo12345',
        ])
            ->assertRedirect(route('install.shop'))
            ->assertSessionHasErrors(['install' => __('installer.shop.failed', ['message' => 'Tabuľka už existuje'], 'cs')])
            ->assertSessionMissing('_old_input.admin_password');
    }
}
