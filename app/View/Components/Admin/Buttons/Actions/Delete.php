<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Delete as Base;

class Delete extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'trash';
    }
}
