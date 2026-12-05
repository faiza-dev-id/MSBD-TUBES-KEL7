<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SeedLargeDemoDatasetCommandTest extends TestCase
{
    public function test_large_demo_seed_requires_local_environment(): void
    {
        $this->app->detectEnvironment(static fn () => 'testing');

        $this->assertSame(1, Artisan::call('demo:seed-besar', ['--confirm' => true]));
        $this->assertStringContainsString('hanya boleh dibuat pada environment local', Artisan::output());
    }

    public function test_large_demo_seed_requires_explicit_confirmation(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');

        $this->assertSame(1, Artisan::call('demo:seed-besar'));
        $this->assertStringContainsString('Tambahkan --confirm', Artisan::output());
    }
}
