<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions\Modal;

use BladeUIKitBootstrap\Components\Buttons\Actions\Modal\ConfirmNo as Base;

class ConfirmNo extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'times';
    }
}
