<?php

namespace App\Modules\Scorecard\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Karne')]
class ScorecardPage extends Component
{
    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.scorecard.page', [
            'organizationName' => (string) Organization::query()->whereKey($user->organization_id)->value('name'),
            'userName' => $user->name,
            'roleLabel' => $user->role->label(),
            'heroCards' => ['target', 'pipeline', 'net', 'overdue'],
        ]);
    }
}
