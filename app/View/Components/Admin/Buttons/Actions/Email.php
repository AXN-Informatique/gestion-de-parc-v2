<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Email as Base;

class Email extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'envelope';
    }
}
