<?php

namespace App\Livewire\Shell;

use App\Actions\Users\SetTheme;
use App\Enums\ThemeColor;
use App\Enums\ThemeMode;
use App\Livewire\Concerns\RequiresSignedInUser;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Chooses the color and mode of the app. The page changes at once, and this
 * saves the choice.
 */
class AppearanceMenu extends Component
{
    use RequiresSignedInUser;

    #[Renderless]
    public function save(string $color, string $mode, SetTheme $setTheme): void
    {
        $setTheme->handle($this->user(), ['color' => $color, 'mode' => $mode]);
    }

    public function render(): View
    {
        return view('livewire.shell.appearance-menu', [
            'user' => $this->user(),
            'colors' => ThemeColor::cases(),
            'modes' => ThemeMode::cases(),
        ]);
    }
}
