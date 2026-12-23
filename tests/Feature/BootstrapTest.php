<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BootstrapTest extends TestCase
{
    public function test_landing_and_health_route_respond(): void
    {
        $this->get('/')->assertOk()->assertSee('SI-PRODI');
        $this->get('/up')->assertOk();
    }

    public function test_guest_is_redirected_to_panel_login(): void
    {
        $this->get('/admin')->assertRedirect(route('auth.login'));
    }

    public function test_panel_is_denied_by_default_even_for_active_user(): void
    {
        $user = (new User)->forceFill(['active' => true]);
        $this->assertFalse($user->canUseWorkspace());
    }

    public function test_local_test_opt_in_does_not_admit_unassigned_or_inactive_user(): void
    {
        config(['siprodi.bootstrap_panel_enabled' => true]);
        $active = (new User)->forceFill(['active' => true]);
        $inactive = (new User)->forceFill(['active' => false]);

        $this->assertFalse($active->canUseWorkspace());
        $this->assertFalse($inactive->canUseWorkspace());
        $this->get('/admin/login')->assertOk()->assertSee('Masuk ke ruang kerja');
    }

    public function test_production_panel_access_is_always_denied_during_m0(): void
    {
        $this->app->instance('env', 'production');
        config(['siprodi.bootstrap_panel_enabled' => true]);
        $user = (new User)->forceFill(['active' => true]);

        $this->assertFalse($user->canUseWorkspace());
        $this->get('/admin/login')->assertForbidden();
        $this->post('/admin/login', ['email' => 'fixture@example.test', 'password' => 'FixturePassword12'])->assertStatus(419);
        $this->withSession(['_token' => 'csrf-test'])->post('/admin/login', [
            '_token' => 'csrf-test', 'email' => 'fixture@example.test', 'password' => 'FixturePassword12',
        ])->assertForbidden();
    }

    public function test_evidence_disk_is_private(): void
    {
        $this->assertSame('private', config('siprodi.evidence_disk'));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.private.root'));
        $this->assertSame('private', config('filesystems.disks.private.visibility'));
        $this->assertFalse(config('filesystems.disks.private.serve'));
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Makassar', config('siprodi.display_timezone'));
    }

    public function test_mysql_disposable_foundation_schema(): void
    {
        // Read-only test: never invokes migrate:fresh or deletes records.
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('siprodi_test', DB::connection()->getDatabaseName());
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'password', 'active', 'email_verified_at',
            'remember_token', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('cache'));
        $this->assertTrue(Schema::hasColumns('notifications', [
            'recipient_user_id', 'unit_period_id', 'event_key', 'type', 'payload', 'read_at',
        ]));
    }
}
