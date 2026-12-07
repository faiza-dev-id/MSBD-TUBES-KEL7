<?php

namespace Tests\Feature;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;

class CompleteDemoGradesCommandTest extends TestCase
{
    public function test_command_refuses_to_run_outside_the_local_environment(): void
    {
        config(['app.env' => 'testing']);

        $exitCode = Artisan::call('demo:lengkapi-nilai', [
            '--kelas' => 'XII MIA 3',
            '--periode' => 2,
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('APP_ENV=local', Artisan::output());
    }
}
