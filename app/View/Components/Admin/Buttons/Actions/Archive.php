<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Archive as Base;

class Archive extends Base
{
    protected function onAttributesSet(): void
    {
        $this->variant ??= 'secondary';
        $this->icon ??= 'archive';
    }
}
