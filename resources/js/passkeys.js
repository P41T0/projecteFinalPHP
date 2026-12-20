import { Passkeys, UserCancelledError } from "@laravel/passkeys";

// Expose the passkey package to Blade/Livewire integrations before notifying listeners.
window.Passkeys = Passkeys;
window.PasskeyUserCancelledError = UserCancelledError;
window.dispatchEvent(new CustomEvent("passkeys:ready"));
