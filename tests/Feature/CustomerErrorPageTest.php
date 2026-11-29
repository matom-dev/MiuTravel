<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class CustomerErrorPageTest extends TestCase
{
    public function test_customer_server_error_hides_technical_details_even_with_debug_enabled(): void
    {
        config(['app.debug' => true]);
        Route::get('/test-customer-error', fn () => throw new RuntimeException('SQLSTATE private-database-path'));

        $this->get('/test-customer-error')->assertStatus(500)
            ->assertSee('Chưa thể tải trang lúc này')
            ->assertSee(route('tour'), false)
            ->assertSee('Về trang chủ')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('private-database-path');
    }

    public function test_error_pages_render_without_database_access(): void
    {
        \DB::shouldReceive('connection')->never();

        foreach ([404 => 'Không tìm thấy trang', 419 => 'Phiên làm việc đã hết hạn', 503 => 'Miu Travel tạm thời gián đoạn'] as $status => $message) {
            Route::get('/test-error-'.$status, fn () => abort($status, 'private-error-message'));
            $this->get('/test-error-'.$status)->assertStatus($status)
                ->assertSee($message)->assertDontSee('private-error-message');
        }
    }

    public function test_admin_debugging_and_json_responses_still_use_framework_handling(): void
    {
        config(['app.debug' => true]);
        Route::get('/admin/test-error', fn () => throw new RuntimeException('admin-debug-detail'));
        Route::get('/test-json-error', fn () => abort(422, 'Invalid selection'));

        $this->get('/admin/test-error')->assertStatus(500)->assertSee('admin-debug-detail');
        $this->getJson('/test-json-error')->assertStatus(422)->assertJson(['message' => 'Invalid selection']);
    }
}
