import './bootstrap';
import './reveal-styles';
import { downloadMatchImage } from './match-image';

document.querySelectorAll('[data-code-input]').forEach((field) => {
    const original = field.querySelector('input');
    const boxes = field.querySelector('template').content.firstElementChild.cloneNode(true);
    const inputs = Array.from(boxes.querySelectorAll('input'));
    const hadFocus = document.activeElement === original;
    const syncCode = () => {
        original.value = inputs.map((input) => input.value).join('');
    };

    inputs.forEach((input, index) => {
        input.value = original.value[index] ?? '';
        input.addEventListener('focus', () => input.select());
        input.addEventListener('input', () => {
            input.value = input.value.replace(/[^a-z0-9]/gi, '').toUpperCase();
            syncCode();
            if (input.value) inputs[index + 1]?.focus();
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && !input.value) inputs[index - 1]?.focus();
            if (event.key === 'ArrowLeft') inputs[index - 1]?.focus();
            if (event.key === 'ArrowRight') inputs[index + 1]?.focus();
        });
        input.addEventListener('paste', (event) => {
            event.preventDefault();
            const code = event.clipboardData.getData('text').replace(/[^a-z0-9]/gi, '').toUpperCase();
            if (!code) return;

            const start = code.length >= inputs.length ? 0 : index;
            const characters = code.slice(0, inputs.length - start);
            Array.from(characters).forEach((character, offset) => {
                inputs[start + offset].value = character;
            });
            syncCode();
            inputs[Math.min(start + characters.length, inputs.length - 1)].focus();
        });
    });

    const autofocus = original.autofocus;
    original.removeAttribute('id');
    original.removeAttribute('autofocus');
    original.type = 'hidden';
    field.append(boxes);
    original.form.addEventListener('submit', syncCode);
    if (hadFocus || (autofocus && document.activeElement === document.body)) inputs[0].focus();
});


const joinForm = document.querySelector('[data-join-form]');

if (joinForm) {
    const entries = joinForm.querySelector('[data-guest-entries]');
    const template = joinForm.querySelector('[data-guest-template]');
    const add = joinForm.querySelector('[data-add-guest]');
    let nextIndex = entries.children.length;

    const updateControls = () => {
        add.hidden = false;
        add.disabled = entries.children.length >= 20;
        entries.querySelectorAll('[data-remove-guest]').forEach((button) => {
            button.hidden = entries.children.length === 1;
        });
    };

    add.addEventListener('click', () => {
        const markup = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        entries.insertAdjacentHTML('beforeend', markup);
        entries.lastElementChild.querySelector('input').focus();
        updateControls();
    });

    entries.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-guest]');
        if (!remove || entries.children.length === 1) return;

        remove.closest('fieldset').remove();
        updateControls();
        add.focus();
    });

    joinForm.addEventListener('submit', () => {
        Array.from(entries.children).forEach((entry, index) => {
            entry.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/^guests\[\d+\]/, 'guests[' + index + ']');
            });
        });
    });

    updateControls();
}

const downloadMatch = document.querySelector('[data-download-match]');

if (downloadMatch) {
    const details = downloadMatch.closest('[data-match-details]');
    const error = details.querySelector('[data-download-error]');
    downloadMatch.hidden = false;

    downloadMatch.addEventListener('click', () => {
        error.hidden = true;

        try {
            downloadMatchImage({
                title: details.dataset.exchangeTitle,
                recipient: document.querySelector('[data-match-name]').textContent,
                wishes: Array.from(details.querySelectorAll('.gift-wishes li > span'), (wish) => wish.textContent),
            });
        } catch {
            error.hidden = false;
        }
    });
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy], [data-copy-text]');

    if (!button) return;

    const input = button.dataset.copy ? document.getElementById(button.dataset.copy) : null;
    const source = input?.value ?? button.dataset.copyText;

    if (!source) return;

    try {
        await navigator.clipboard.writeText(source);
        const originalText = button.textContent;
        button.textContent = 'Copied!';
        window.setTimeout(() => { button.textContent = originalText; }, 1500);
    } catch {
        if (input) {
            input.focus();
            input.select();
        } else {
            const code = button.previousElementSibling;

            if (code?.matches('code')) {
                const range = document.createRange();
                range.selectNodeContents(code);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
            } else {
                window.prompt('Copy this access code', source);
                return;
            }
        }
        button.textContent = 'Select and copy';
    }
});
