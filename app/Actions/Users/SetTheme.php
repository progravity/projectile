<?php

namespace App\Actions\Users;

use App\Actions\Concerns\ValidatesInput;
use App\Enums\ThemeColor;
use App\Enums\ThemeMode;
use App\Models\User;
use Illuminate\Validation\Rule;

class SetTheme
{
    use ValidatesInput;

    /**
     * Save the color and mode a user has the app in.
     *
     * @param  array<string, mixed>  $input  color, mode
     */
    public function handle(User $user, array $input): User
    {
        $validated = $this->validate($input, [
            'color' => ['required', Rule::enum(ThemeColor::class)],
            'mode' => ['required', Rule::enum(ThemeMode::class)],
        ]);

        $user->forceFill(['theme_color' => $validated['color'], 'theme_mode' => $validated['mode']])->save();

        return $user;
    }
}
