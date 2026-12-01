<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\Order;
use Grazulex\AutoBuilder\Bricks\Brick;
use Grazulex\AutoBuilder\BuiltIn\Actions\CreateModel;
use Grazulex\AutoBuilder\BuiltIn\Actions\UpdateModel;
use Grazulex\AutoBuilder\BuiltIn\Actions\WebhookAnswer;
use Grazulex\AutoBuilder\BuiltIn\Conditions\FieldEquals;
use Grazulex\AutoBuilder\BuiltIn\Conditions\FieldGreaterThan;
use Grazulex\AutoBuilder\BuiltIn\Triggers\OnModelCreated;
use Grazulex\AutoBuilder\BuiltIn\Triggers\OnWebhookReceived;
use Grazulex\AutoBuilder\Models\Flow;
use Illuminate\Database\Seeder;

/**
 * Seeds the two flows used in the YouTube live demo (/demo page).
 *
 * Nodes use the editor's shape (position + data.*) so they render on the canvas.
 */
class AutoBuilderDemoSeeder extends Seeder
{
    public const BIG_ORDER_FLOW = 'Demo: Big order alert';

    public const PAYMENT_FLOW = 'Demo: Payment webhook';

    public function run(): void
    {
        Flow::query()->whereIn('name', [self::BIG_ORDER_FLOW, self::PAYMENT_FLOW])->forceDelete();

        $this->seedBigOrderFlow();
        $this->seedPaymentWebhookFlow();
    }

    /**
     * Order created → total > 5000 ? red alert + mark order "priority" : blue alert.
     */
    private function seedBigOrderFlow(): void
    {
        Flow::create([
            'name' => self::BIG_ORDER_FLOW,
            'description' => 'When an order is placed, alert the team. Orders above the threshold are flagged as priority.',
            'active' => true,
            'nodes' => [
                $this->node('trigger-order', 'trigger', OnModelCreated::class, 300, 0, [
                    'model' => Order::class,
                ]),
                $this->node('condition-big', 'condition', FieldGreaterThan::class, 300, 150, [
                    'field' => 'model.total',
                    'operator' => '>',
                    'value' => '5000',
                ]),
                $this->node('action-big-alert', 'action', CreateModel::class, 40, 330, [
                    'model' => Alert::class,
                    'attributes' => [
                        'level' => 'danger',
                        'title' => 'Big order!',
                        'message' => '{{ model.customer_name }} just ordered ₹{{ model.total }}. Call them now.',
                    ],
                    'store_as' => 'alert',
                ]),
                $this->node('action-mark-priority', 'action', UpdateModel::class, 40, 500, [
                    'model_field' => 'model',
                    'model_class' => Order::class,
                    'attributes' => ['status' => 'priority'],
                    'store_as' => 'updated_order',
                ]),
                $this->node('action-normal-alert', 'action', CreateModel::class, 560, 330, [
                    'model' => Alert::class,
                    'attributes' => [
                        'level' => 'info',
                        'title' => 'New order',
                        'message' => '{{ model.customer_name }} ordered ₹{{ model.total }}.',
                    ],
                    'store_as' => 'alert',
                ]),
            ],
            'edges' => [
                $this->edge('e1', 'trigger-order', 'condition-big'),
                $this->edge('e2', 'condition-big', 'action-big-alert', 'true'),
                $this->edge('e3', 'action-big-alert', 'action-mark-priority'),
                $this->edge('e4', 'condition-big', 'action-normal-alert', 'false'),
            ],
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ]);
    }

    /**
     * POST /autobuilder/webhook/payment → status == failed ? red alert : green alert → JSON reply.
     */
    private function seedPaymentWebhookFlow(): void
    {
        Flow::create([
            'name' => self::PAYMENT_FLOW,
            'description' => 'A payment provider calls this URL. Failed payments raise a red alert.',
            'active' => true,
            'nodes' => [
                $this->node('trigger-webhook', 'trigger', OnWebhookReceived::class, 300, 0, [
                    'path' => 'payment',
                    'method' => 'POST',
                    'secret' => '',
                ]),
                $this->node('condition-failed', 'condition', FieldEquals::class, 300, 150, [
                    'field' => 'body.status',
                    'operator' => '==',
                    'value' => 'failed',
                ]),
                $this->node('action-failed-alert', 'action', CreateModel::class, 40, 330, [
                    'model' => Alert::class,
                    'attributes' => [
                        'level' => 'danger',
                        'title' => 'Payment failed',
                        'message' => 'Order #{{ body.order_id }} payment failed: {{ body.reason }}',
                    ],
                    'store_as' => 'alert',
                ]),
                $this->node('action-paid-alert', 'action', CreateModel::class, 560, 330, [
                    'model' => Alert::class,
                    'attributes' => [
                        'level' => 'success',
                        'title' => 'Payment received',
                        'message' => 'Order #{{ body.order_id }} paid ₹{{ body.amount }}.',
                    ],
                    'store_as' => 'alert',
                ]),
                $this->node('action-answer', 'action', WebhookAnswer::class, 300, 500, [
                    'status_code' => 200,
                    'content_type' => 'application/json',
                    'response_body' => '{"received": true, "order_id": "{{ body.order_id }}", "status": "{{ body.status }}"}',
                ]),
            ],
            'edges' => [
                $this->edge('e1', 'trigger-webhook', 'condition-failed'),
                $this->edge('e2', 'condition-failed', 'action-failed-alert', 'true'),
                $this->edge('e3', 'condition-failed', 'action-paid-alert', 'false'),
                $this->edge('e4', 'action-failed-alert', 'action-answer'),
                $this->edge('e5', 'action-paid-alert', 'action-answer'),
            ],
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ]);
    }

    /**
     * @param  class-string<Brick>  $brick
     * @param  array<string, mixed>  $config
     * @return array{id: string, type: string, position: array{x: int, y: int}, data: array<string, mixed>}
     */
    private function node(string $id, string $type, string $brick, int $x, int $y, array $config): array
    {
        $instance = app($brick);

        return [
            'id' => $id,
            'type' => $type,
            'position' => ['x' => $x, 'y' => $y],
            'data' => [
                'brick' => $brick,
                'label' => $instance->name(),
                'icon' => $instance->icon(),
                'config' => $config,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function edge(string $id, string $source, string $target, ?string $sourceHandle = null): array
    {
        $edge = ['id' => $id, 'source' => $source, 'target' => $target, 'type' => 'labeled', 'animated' => false];

        if ($sourceHandle !== null) {
            $edge['sourceHandle'] = $sourceHandle;
        }

        return $edge;
    }
}
