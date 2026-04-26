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

const richTextAllowedTags = new Set([
    'P',
    'BR',
    'H2',
    'H3',
    'H4',
    'STRONG',
    'B',
    'EM',
    'I',
    'U',
    'S',
    'UL',
    'OL',
    'LI',
    'A',
    'BLOCKQUOTE',
    'TABLE',
    'THEAD',
    'TBODY',
    'TR',
    'TH',
    'TD',
]);

const richTextDroppedTags = new Set([
    'SCRIPT',
    'STYLE',
    'IFRAME',
    'OBJECT',
    'EMBED',
    'SVG',
    'MATH',
    'FORM',
]);

function isSafeRichTextHref(href) {
    if (! href) {
        return false;
    }

    if (href.startsWith('#') || href.startsWith('/')) {
        return true;
    }

    try {
        return ['http:', 'https:', 'mailto:', 'tel:'].includes(new URL(href, window.location.origin).protocol);
    } catch {
        return false;
    }
}

function sanitizeRichTextNode(node) {
    Array.from(node.children).forEach((child) => {
        if (richTextDroppedTags.has(child.tagName)) {
            child.remove();
            return;
        }

        sanitizeRichTextNode(child);

        if (! richTextAllowedTags.has(child.tagName)) {
            child.replaceWith(...Array.from(child.childNodes));
            return;
        }

        const href = child.tagName === 'A' ? child.getAttribute('href') : null;
        Array.from(child.attributes).forEach((attribute) => child.removeAttribute(attribute.name));

        if (child.tagName === 'A' && isSafeRichTextHref(href)) {
            child.setAttribute('href', href);
            child.setAttribute('rel', 'noopener noreferrer');

            if (/^https?:\/\//i.test(href)) {
                child.setAttribute('target', '_blank');
            }
        }
    });
}

function sanitizeRichTextHtml(html) {
    const template = document.createElement('template');
    template.innerHTML = html;
    sanitizeRichTextNode(template.content);

    return template.innerHTML;
}

function insertRichTextHtml(html) {
    document.execCommand('insertHTML', false, sanitizeRichTextHtml(html));
}

function escapeRichTextHtml(text) {
    const element = document.createElement('div');
    element.textContent = text;

    return element.innerHTML;
}

function refreshRichTextEditor(editor, input, surface) {
    if (document.activeElement === surface) {
        return;
    }

    const nextValue = input.value || '<p><br></p>';

    if (editor.dataset.richTextLastValue === nextValue) {
        return;
    }

    surface.innerHTML = sanitizeRichTextHtml(nextValue) || '<p><br></p>';
    editor.dataset.richTextLastValue = nextValue;
}

function syncRichTextInput(editor, input, surface) {
    input.value = sanitizeRichTextHtml(surface.innerHTML).trim();
    editor.dataset.richTextLastValue = input.value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

function runRichTextCommand(command, value = null) {
    document.execCommand(command, false, value);
}

function initializeRichTextEditors(root = document) {
    root.querySelectorAll('[data-rich-text-editor]').forEach((editor) => {
        const surface = editor.querySelector('[data-rich-text-surface]');
        const input = editor.querySelector('[data-rich-text-input]');

        if (! surface || ! input) {
            return;
        }

        if (editor.dataset.richTextReady === 'true') {
            refreshRichTextEditor(editor, input, surface);
            return;
        }

        editor.dataset.richTextReady = 'true';
        surface.innerHTML = sanitizeRichTextHtml(input.value || '<p><br></p>') || '<p><br></p>';
        editor.dataset.richTextLastValue = input.value || '<p><br></p>';

        editor.querySelectorAll('[data-rich-text-command]').forEach((button) => {
            button.addEventListener('click', () => {
                surface.focus();
                runRichTextCommand(button.dataset.richTextCommand, button.dataset.richTextValue || null);
                syncRichTextInput(editor, input, surface);
            });
        });

        editor.querySelectorAll('[data-rich-text-link]').forEach((button) => {
            button.addEventListener('click', () => {
                surface.focus();
                const href = window.prompt('Masukkan URL atau email tujuan');

                if (! href || ! isSafeRichTextHref(href)) {
                    return;
                }

                runRichTextCommand('createLink', href);
                syncRichTextInput(editor, input, surface);
            });
        });

        surface.addEventListener('input', () => syncRichTextInput(editor, input, surface));
        surface.addEventListener('blur', () => syncRichTextInput(editor, input, surface));
        surface.addEventListener('paste', (event) => {
            event.preventDefault();

            const html = event.clipboardData?.getData('text/html');
            const text = event.clipboardData?.getData('text/plain');

            if (html) {
                insertRichTextHtml(html);
            } else if (text) {
                insertRichTextHtml(text
                    .split(/\n{2,}/)
                    .map((paragraph) => `<p>${escapeRichTextHtml(paragraph.trim()).replace(/\n/g, '<br>')}</p>`)
                    .join(''));
            }

            syncRichTextInput(editor, input, surface);
        });
    });
}

document.addEventListener('DOMContentLoaded', () => initializeRichTextEditors());
document.addEventListener('livewire:init', () => {
    window.Livewire?.hook('morph.updated', ({ el }) => initializeRichTextEditors(el));
});

new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
        mutation.addedNodes.forEach((node) => {
            if (node instanceof HTMLElement) {
                initializeRichTextEditors(node);
            }
        });
    });
}).observe(document.documentElement, { childList: true, subtree: true });
