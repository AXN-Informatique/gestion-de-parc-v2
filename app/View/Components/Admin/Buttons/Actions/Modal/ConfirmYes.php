<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions\Modal;

use BladeUIKitBootstrap\Components\Buttons\Actions\Modal\ConfirmYes as Base;

class ConfirmYes extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'check';
    }
}
