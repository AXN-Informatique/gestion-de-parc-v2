<?php

declare(strict_types=1);

namespace App\Livewire;

use Axn\LivewireUploadHandler\Livewire\Item as LuhItem;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Isolate;

#[Isolate]
class AdminLogoUpload extends LuhItem
{
    public function render(): View
    {
        return view('livewire.admin-logo-upload');
    }
}
