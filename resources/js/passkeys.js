import { Passkeys, UserCancelledError } from "@laravel/passkeys";

document.addEventListener("alpine:init", () => {
    window.Alpine.data("passkeyVerify", () => ({
        supported: false,
        loading: false,
        error: null,

        init() {
            this.updateSupport();
            window.addEventListener(
                "passkeys:ready",
                () => this.updateSupport(),
                { once: true },
            );
        },

        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },

        async verify() {
            this.loading = true;
            this.error = null;

            try {
                const response = await window.Passkeys.verify({
                    routes: {
                        options: this.$el.dataset.optionsRoute,
                        submit: this.$el.dataset.submitRoute,
                    },
                });

                window.location.assign(response.redirect || "/");
            } catch (error) {
                if (!(error instanceof window.PasskeyUserCancelledError)) {
                    this.error = error?.message || String(error);
                }
            } finally {
                this.loading = false;
            }
        },
    }));

    window.Alpine.data("passkeyRegistration", () => ({
        supported: false,
        showForm: false,
        name: "",
        loading: false,
        error: null,

        init() {
            this.updateSupport();
            window.addEventListener(
                "passkeys:ready",
                () => this.updateSupport(),
                { once: true },
            );
        },

        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },

        async register() {
            if (!this.name.trim()) return;

            this.loading = true;
            this.error = null;

            try {
                await window.Passkeys.register({ name: this.name.trim() });
                this.name = "";
                this.showForm = false;
                await this.$wire.loadPasskeys();
            } catch (error) {
                if (!(error instanceof window.PasskeyUserCancelledError)) {
                    this.error = error?.message || String(error);
                }
            } finally {
                this.loading = false;
            }
        },
    }));
});

// Expose the passkey package to Blade/Livewire integrations before notifying listeners.
window.Passkeys = Passkeys;
window.PasskeyUserCancelledError = UserCancelledError;
window.dispatchEvent(new CustomEvent("passkeys:ready"));
