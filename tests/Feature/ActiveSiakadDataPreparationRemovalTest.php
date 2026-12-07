<?php

namespace Tests\Feature;

use App\Services\ActiveSiakadDataPreparation;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ActiveSiakadDataPreparationRemovalTest extends TestCase
{
    public function test_active_data_preparation_utility_is_outside_autoload_and_not_registered(): void
    {
        $this->assertFalse(class_exists(ActiveSiakadDataPreparation::class));
        $this->assertArrayNotHasKey('siakad:prepare-active-data', Artisan::all());
    }
}
