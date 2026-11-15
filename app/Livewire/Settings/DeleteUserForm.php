<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $deleted = DB::transaction(function (): bool {
            $user = User::query()->lockForUpdate()->findOrFail(Auth::id());

            if ($user->orders()->exists()) {
                return false;
            }

            return (bool) $user->delete();
        });

        if (! $deleted) {
            $this->addError('accountDeletion', 'This account could not be deleted. Accounts with existing orders must be retained.');

            return;
        }

        $logout();

        $this->redirect('/', navigate: true);
    }
}
