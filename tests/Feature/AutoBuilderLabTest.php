<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AutoBuilderLabSeeder;
use Grazulex\AutoBuilder\Flow\FlowRunner;
use Grazulex\AutoBuilder\Jobs\RunFlowJob;
use Grazulex\AutoBuilder\Models\Flow;
use Grazulex\AutoBuilder\Models\FlowRun;
use Grazulex\AutoBuilder\Trigger\TriggerManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Lab checks for grazulex/laravel-autobuilder, mirroring the Laravel News article.
 */
class AutoBuilderLabTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_rejected_from_the_editor(): void
    {
        $this->get('/autobuilder')->assertStatus(401);
        $this->getJson('/autobuilder/api/flows')->assertStatus(401);
    }

    public function test_any_logged_in_user_gets_in_when_the_gate_is_not_defined(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/autobuilder/api/flows')->assertOk();
    }

    public function test_defined_gate_blocks_non_admins(): void
    {
        Gate::define('access-autobuilder', fn (User $user): bool => $user->email === 'admin@example.test');

        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $other = User::factory()->create();

        $this->actingAs($other)->getJson('/autobuilder/api/flows')->assertForbidden();
        $this->actingAs($admin)->getJson('/autobuilder/api/flows')->assertOk();
    }

    public function test_health_stats_are_public(): void
    {
        $this->seed(AutoBuilderLabSeeder::class);

        $this->getJson('/autobuilder/health/stats')
            ->assertOk()
            ->assertJsonPath('statistics.flows.total', 2);
    }

    public function test_run_history_stores_payload_variables_and_logs(): void
    {
        $this->seed(AutoBuilderLabSeeder::class);
        $flow = Flow::where('name', 'Contact signup automation')->firstOrFail();

        app(FlowRunner::class)->run($flow, ['contact' => ['email' => '  ALEX@EXAMPLE.TEST  ', 'subscribed' => 'yes']]);

        $run = FlowRun::where('flow_id', $flow->id)->latest()->firstOrFail();
        $this->assertSame('completed', $run->status);
        $this->assertSame('  ALEX@EXAMPLE.TEST  ', $run->payload['contact']['email'], 'original payload kept');
        $this->assertSame('alex@example.test', $run->variables['contact']['email'], 'normalised value in variables');
        $this->assertContains(
            'Welcome, alex@example.test. Your subscription is confirmed.',
            array_column($run->logs, 'message'),
        );
    }

    public function test_model_created_trigger_queues_a_job_when_async(): void
    {
        config(['autobuilder.execution.async' => true]);
        Queue::fake();
        $this->seed(AutoBuilderLabSeeder::class);
        app(TriggerManager::class)->bootActiveFlows();

        User::factory()->create(['name' => 'Ada']);

        Queue::assertPushed(RunFlowJob::class);
        $this->assertSame(0, FlowRun::count(), 'nothing runs until a worker picks the job up');
    }

    public function test_model_created_trigger_runs_inline_when_sync(): void
    {
        config(['autobuilder.execution.async' => false]);
        $this->seed(AutoBuilderLabSeeder::class);
        app(TriggerManager::class)->bootActiveFlows();

        User::factory()->create(['name' => 'Ada']);

        $flow = Flow::where('name', 'Welcome new user')->firstOrFail();
        $run = FlowRun::where('flow_id', $flow->id)->latest()->firstOrFail();
        $this->assertSame('completed', $run->status);
        $this->assertContains(
            'Welcome, Ada. Your account is ready. Shout: ADA',
            array_column($run->logs, 'message'),
        );
    }

    public function test_flow_created_active_in_the_same_process_does_not_fire_until_reboot(): void
    {
        config(['autobuilder.execution.async' => false]);
        $this->seed(AutoBuilderLabSeeder::class);

        User::factory()->create(['name' => 'Ada']);

        $this->assertSame(0, FlowRun::count());
    }
}
