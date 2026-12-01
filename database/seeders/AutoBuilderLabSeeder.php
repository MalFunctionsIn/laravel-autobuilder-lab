<?php

namespace Database\Seeders;

use App\AutoBuilder\Actions\NormaliseContactEmail;
use App\Models\User;
use Grazulex\AutoBuilder\BuiltIn\Actions\LogMessage;
use Grazulex\AutoBuilder\BuiltIn\Conditions\FieldEquals;
use Grazulex\AutoBuilder\BuiltIn\Triggers\OnManualTrigger;
use Grazulex\AutoBuilder\BuiltIn\Triggers\OnModelCreated;
use Grazulex\AutoBuilder\Models\Flow;
use Illuminate\Database\Seeder;

/**
 * Seeds the two flows described in the Laravel News AutoBuilder article.
 *
 * Nodes use the editor's (Vue Flow) shape: position + data.{brick,label,icon,config},
 * so the flows render on the canvas and pass the Validate button.
 */
class AutoBuilderLabSeeder extends Seeder
{
    public function run(): void
    {
        Flow::query()->whereIn('name', ['Contact signup automation', 'Welcome new user'])->forceDelete();

        Flow::create([
            'name' => 'Contact signup automation',
            'description' => 'Normalise the email, then branch on contact.subscribed',
            'active' => true,
            'nodes' => [
                $this->node('trigger-1', 'trigger', OnManualTrigger::class, 'Manual Trigger', 'play', 250, 0, []),
                $this->node('action-normalise', 'action', NormaliseContactEmail::class, 'Normalise Contact Email', 'mail', 250, 140, []),
                $this->node('condition-subscribed', 'condition', FieldEquals::class, 'Field Equals', 'equal', 250, 280, [
                    'field' => 'contact.subscribed',
                    'operator' => '==',
                    'value' => 'yes',
                ]),
                $this->node('action-welcome', 'action', LogMessage::class, 'Log Message', 'file-text', 50, 440, [
                    'message' => 'Welcome, {{ contact.email }}. Your subscription is confirmed.',
                    'level' => 'info',
                    'log_to_laravel' => true,
                    'log_to_context' => true,
                ]),
                $this->node('action-skip', 'action', LogMessage::class, 'Log Message', 'file-text', 450, 440, [
                    'message' => 'Skipped newsletter for {{ contact.email }}.',
                    'level' => 'info',
                    'log_to_laravel' => true,
                    'log_to_context' => true,
                ]),
            ],
            'edges' => [
                $this->edge('e1', 'trigger-1', 'action-normalise'),
                $this->edge('e2', 'action-normalise', 'condition-subscribed'),
                $this->edge('e3', 'condition-subscribed', 'action-welcome', 'true'),
                $this->edge('e4', 'condition-subscribed', 'action-skip', 'false'),
            ],
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ]);

        Flow::create([
            'name' => 'Welcome new user',
            'description' => 'Log a welcome line whenever a User is created',
            'active' => true,
            'nodes' => [
                $this->node('trigger-1', 'trigger', OnModelCreated::class, 'Model Created', 'file-plus', 250, 0, [
                    'model' => User::class,
                ]),
                $this->node('action-welcome', 'action', LogMessage::class, 'Log Message', 'file-text', 250, 160, [
                    'message' => 'Welcome, {{ model.name }}. Your account is ready. Shout: {{ model.name | upper }}',
                    'level' => 'info',
                    'log_to_laravel' => true,
                    'log_to_context' => true,
                ]),
            ],
            'edges' => [
                $this->edge('e1', 'trigger-1', 'action-welcome'),
            ],
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function node(string $id, string $type, string $brick, string $label, string $icon, int $x, int $y, array $config): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'position' => ['x' => $x, 'y' => $y],
            'data' => [
                'brick' => $brick,
                'label' => $label,
                'icon' => $icon,
                'config' => $config,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function edge(string $id, string $source, string $target, ?string $sourceHandle = null): array
    {
        return array_filter([
            'id' => $id,
            'source' => $source,
            'target' => $target,
            'sourceHandle' => $sourceHandle,
            'type' => 'labeled',
            'animated' => false,
        ], fn ($value) => $value !== null);
    }
}
