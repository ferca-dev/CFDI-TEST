<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CfdiCommandsTest extends TestCase
{
    private const string OUTPUT_PATH = 'cfdi/output/test-command.xml';

    protected function tearDown(): void
    {
        Storage::disk('local')->delete(self::OUTPUT_PATH);

        parent::tearDown();
    }

    public function test_generate_and_validate_commands_complete_successfully(): void
    {
        $this->artisan('cfdi:generate', [
            'input' => 'cfdi/input.json',
            '--output' => self::OUTPUT_PATH,
            '--date' => '2026-08-15T12:00:00',
        ])->assertSuccessful();

        Storage::disk('local')->assertExists(self::OUTPUT_PATH);

        $this->artisan('cfdi:validate', [
            'xml' => self::OUTPUT_PATH,
        ])->assertSuccessful();
    }

    public function test_generate_command_fails_with_a_clear_message_for_a_missing_input(): void
    {
        $this->artisan('cfdi:generate', [
            'input' => 'cfdi/missing.json',
        ])
            ->expectsOutputToContain('No existe el archivo JSON de entrada')
            ->assertFailed();
    }

    public function test_validate_command_fails_with_a_clear_message_for_a_missing_xml(): void
    {
        $this->artisan('cfdi:validate', [
            'xml' => 'cfdi/missing.xml',
        ])
            ->expectsOutputToContain('No existe el archivo XML: cfdi/missing.xml')
            ->assertFailed();
    }
}
