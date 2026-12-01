<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Order;
use Database\Seeders\AutoBuilderDemoSeeder;
use Grazulex\AutoBuilder\Models\Flow;
use Grazulex\AutoBuilder\Trigger\TriggerManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers every step of the YouTube live demo on /demo.
 */
class AutoBuilderDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['autobuilder.execution.async' => false]);
        $this->seed(AutoBuilderDemoSeeder::class);
        app(TriggerManager::class)->bootActiveFlows();
    }

    public function test_demo_page_renders(): void
    {
        $this->get(route('demo.index'))->assertOk()->assertSee('Live alerts');
    }

    public function test_small_order_creates_an_info_alert(): void
    {
        $this->postJson(route('demo.orders.store'), $this->order(2500))->assertCreated();

        $alert = Alert::sole();
        $this->assertSame('info', $alert->level);
        $this->assertSame('Priya Sharma ordered ₹2500.', $alert->message);
        $this->assertSame('pending', Order::sole()->status);
    }

    public function test_big_order_creates_a_danger_alert_and_marks_priority(): void
    {
        $this->postJson(route('demo.orders.store'), $this->order(12000))->assertCreated();

        $alert = Alert::sole();
        $this->assertSame('danger', $alert->level);
        $this->assertSame('Priya Sharma just ordered ₹12000. Call them now.', $alert->message);
        $this->assertSame('priority', Order::sole()->status);
    }

    public function test_changing_the_threshold_in_the_flow_changes_behaviour_without_code(): void
    {
        $flow = Flow::where('name', AutoBuilderDemoSeeder::BIG_ORDER_FLOW)->firstOrFail();
        $nodes = $flow->nodes;
        $nodes[1]['data']['config']['value'] = '1000';
        $flow->update(['nodes' => $nodes]);

        $this->postJson(route('demo.orders.store'), $this->order(2500))->assertCreated();

        $this->assertSame('danger', Alert::sole()->level);
    }

    public function test_deactivated_flow_produces_no_alerts(): void
    {
        Flow::where('name', AutoBuilderDemoSeeder::BIG_ORDER_FLOW)->firstOrFail()->update(['active' => false]);

        $this->postJson(route('demo.orders.store'), $this->order(12000))->assertCreated();

        $this->assertSame(0, Alert::count());
    }

    public function test_failed_payment_webhook_raises_a_danger_alert_and_answers(): void
    {
        $this->postJson('/autobuilder/webhook/payment', ['order_id' => 7, 'status' => 'failed', 'reason' => 'card declined'])
            ->assertOk()
            ->assertExactJson(['received' => true, 'order_id' => '7', 'status' => 'failed']);

        $alert = Alert::sole();
        $this->assertSame('danger', $alert->level);
        $this->assertSame('Order #7 payment failed: card declined', $alert->message);
    }

    public function test_successful_payment_webhook_raises_a_success_alert(): void
    {
        $this->postJson('/autobuilder/webhook/payment', ['order_id' => 8, 'status' => 'paid', 'amount' => 4999])
            ->assertOk();

        $this->assertSame('Order #8 paid ₹4999.', Alert::sole()->message);
    }

    public function test_reset_clears_orders_and_alerts(): void
    {
        $this->postJson(route('demo.orders.store'), $this->order(12000));

        $this->postJson(route('demo.reset'))->assertOk();

        $this->assertSame(0, Order::count() + Alert::count());
    }

    /**
     * @return array{customer_name: string, email: string, total: int}
     */
    private function order(int $total): array
    {
        return ['customer_name' => 'Priya Sharma', 'email' => 'priya@example.test', 'total' => $total];
    }
}
