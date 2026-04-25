const DEFAULT_FORM_LOCK_MESSAGE = 'Sedang memproses formulir. Mohon tunggu...';

const formLockState = {
    activeCount: 0,
    pendingMessage: null,
};

function dispatchFormLockEvent(name, detail = {}) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}

function showGlobalFormLock(message = DEFAULT_FORM_LOCK_MESSAGE) {
    formLockState.activeCount += 1;

    if (formLockState.activeCount === 1) {
        document.documentElement.classList.add('overflow-hidden');
        dispatchFormLockEvent('cendekia:global-form-lock', { message });
    }
}

function hideGlobalFormLock() {
    if (formLockState.activeCount === 0) {
        return;
    }

    formLockState.activeCount -= 1;

    if (formLockState.activeCount === 0) {
        document.documentElement.classList.remove('overflow-hidden');
        dispatchFormLockEvent('cendekia:global-form-unlock');
    }
}

function formUsesWireSubmit(form) {
    return Array.from(form.attributes).some((attribute) => attribute.name.startsWith('wire:submit'));
}

function shouldUseGlobalFormLock(form) {
    return form instanceof HTMLFormElement
        && form.dataset.uiLock !== 'none'
        && formUsesWireSubmit(form);
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! shouldUseGlobalFormLock(form)) {
        return;
    }

    formLockState.pendingMessage = form.dataset.uiLockMessage || DEFAULT_FORM_LOCK_MESSAGE;
    showGlobalFormLock(formLockState.pendingMessage);
}, true);

document.addEventListener('livewire:init', () => {
    if (! window.Livewire) {
        return;
    }

    window.Livewire.hook('request', ({ succeed, fail }) => {
        if (! formLockState.pendingMessage) {
            return;
        }

        formLockState.pendingMessage = null;

        let resolved = false;

        const finalize = () => {
            if (resolved) {
                return;
            }

            resolved = true;

            queueMicrotask(() => {
                hideGlobalFormLock();
            });
        };

        succeed(finalize);
        fail(finalize);
    });
});

window.addEventListener('beforeunload', () => {
    formLockState.pendingMessage = null;
    formLockState.activeCount = 0;
    document.documentElement.classList.remove('overflow-hidden');
    dispatchFormLockEvent('cendekia:global-form-unlock');
});
