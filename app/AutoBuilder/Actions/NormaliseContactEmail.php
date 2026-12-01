<?php

declare(strict_types=1);

namespace App\AutoBuilder\Actions;

use Grazulex\AutoBuilder\Bricks\Action;
use Grazulex\AutoBuilder\Flow\FlowContext;

/**
 * Lab brick modelled on the Laravel News example:
 * trims and lowercases contact.email. Does not validate the address.
 */
class NormaliseContactEmail extends Action
{
    public function name(): string
    {
        return 'Normalise Contact Email';
    }

    public function description(): string
    {
        return 'Trims and lowercases contact.email';
    }

    public function icon(): string
    {
        return 'mail';
    }

    public function category(): string
    {
        return 'Custom';
    }

    public function fields(): array
    {
        return [];
    }

    public function handle(FlowContext $context): FlowContext
    {
        $email = strtolower(trim((string) $context->get('contact.email', '')));

        $context->set('contact.email', $email);

        return $context->info("Normalised email to {$email}");
    }
}
