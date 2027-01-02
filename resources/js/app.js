document.addEventListener("alpine:init", () => {
  window.Alpine.data("toasts", () => ({
    items: [],
    nextId: 0,

    add(event) {
      const id = ++this.nextId;
      this.items.push({ id, ...event.detail });
      setTimeout(() => this.dismiss(id), 5000);
    },

    dismiss(id) {
      this.items = this.items.filter((item) => item.id !== id);
    },
  }));

  window.Alpine.data("productGallery", () => ({
    show(event) {
      const thumbnail = event.currentTarget;
      // A stale srcset would take precedence over the new src.
      if (thumbnail.dataset.srcset) {
        this.$refs.main.srcset = thumbnail.dataset.srcset;
      } else {
        this.$refs.main.removeAttribute("srcset");
      }
      this.$refs.main.src = thumbnail.href;
      this.$root
        .querySelectorAll("[aria-current]")
        .forEach((link) =>
          link.setAttribute(
            "aria-current",
            link === thumbnail ? "true" : "false"
          )
        );
    },
  }));

  window.Alpine.data("actionMessage", () => ({
    shown: false,
    timeout: null,

    init() {
      this.$wire.on(this.$el.dataset.event, () => {
        clearTimeout(this.timeout);
        this.shown = true;
        this.timeout = setTimeout(() => {
          this.shown = false;
        }, 2000);
      });
    },
  }));

  window.Alpine.data("twoFactorChallenge", () => ({
    showRecoveryInput: false,
    code: "",
    recovery_code: "",

    init() {
      this.showRecoveryInput = this.$el.dataset.showRecoveryInput === "true";
    },

    toggleInput() {
      this.showRecoveryInput = !this.showRecoveryInput;
      this.code = "";
      this.recovery_code = "";

      this.$dispatch("clear-2fa-auth-code");

      this.$nextTick(() => {
        if (this.showRecoveryInput) {
          this.$refs.recovery_code?.focus();
        } else {
          this.$dispatch("focus-2fa-auth-code");
        }
      });
    },
  }));

  window.Alpine.data("twoFactorSetupKey", () => ({
    copied: false,

    async copy() {
      try {
        await navigator.clipboard.writeText(this.$el.dataset.clipboardText);
        this.copied = true;
        setTimeout(() => {
          this.copied = false;
        }, 1500);
      } catch {
        console.warn("Could not copy to clipboard");
      }
    },
  }));
});
