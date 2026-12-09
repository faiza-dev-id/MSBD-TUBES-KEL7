<?php

use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::view('/__toast_notification_test', 'layouts.app')->middleware('web');
    Route::post('/__toast_notification_validation', static fn () => back()->withErrors([
        'nama' => 'Nama wajib diisi.',
    ]))->middleware('web');
});

it('renders identical flash aliases once in the top-right notification', function (): void {
    $message = 'Perubahan berhasil disimpan.';

    $response = $this->withoutVite()
        ->withSession([
            'success' => $message,
            'sukses' => $message,
        ])
        ->get('/__toast_notification_test')
        ->assertOk()
        ->assertSee('class="fixed top-5 right-5', false);

    expect(substr_count($response->getContent(), $message))->toBe(1);
});

it('shows validation feedback in the top-right notification without a duplicate page summary', function (): void {
    $message = 'Nama wajib diisi.';

    $this->withoutVite()
        ->from('/__toast_notification_test')
        ->post('/__toast_notification_validation')
        ->assertRedirect('/__toast_notification_test');

    $response = $this->get('/__toast_notification_test')
        ->assertOk()
        ->assertSee('class="fixed top-5 right-5', false)
        ->assertDontSee('Periksa kembali isianmu')
        ->assertDontSee('Periksa kembali isianmu:');

    expect(substr_count($response->getContent(), $message))->toBe(1);
});
