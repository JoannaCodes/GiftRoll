import './bootstrap';
import { downloadMatchImage } from './match-image';

const drawAccess = document.querySelector('[data-draw-access]');
const qrCode = /^#draw=([A-Z0-9]{16}|(?:[A-Z0-9]{4}|[A-Z0-9]{6})-[A-Z0-9]{10})$/i.exec(window.location.hash);
const drawLink = /^#exchange=([A-Z0-9]{10})$/i.exec(window.location.hash);

if (drawAccess && qrCode) {
    history.replaceState(null, '', window.location.pathname + window.location.search);
    const [personalCode, exchangeCode = ''] = qrCode[1].split('-');
    drawAccess.elements.return_code.value = personalCode;
    drawAccess.elements.draw_exchange_code.value = exchangeCode;
    drawAccess.requestSubmit();
} else if (drawAccess && drawLink) {
    drawAccess.elements.draw_exchange_code.value = drawLink[1];
}

const qrCanvas = document.querySelector('[data-personal-qr]');

if (qrCanvas) {
    import('qrcode')
        .then(({ default: encoder }) => encoder.toCanvas(qrCanvas, qrCanvas.dataset.personalQr, { width: 192 }))
        .then(() => {
            qrCanvas.hidden = false;
            qrCanvas.closest('[data-qr-panel]').hidden = false;
        })
        .catch(() => { qrCanvas.hidden = true; });
}

const joinForm = document.querySelector('[data-join-form]');

if (joinForm) {
    const nameInput = joinForm.querySelector('[name="name"]');
    const nameError = document.getElementById('name-client-error');
    const existingNames = JSON.parse(joinForm.dataset.participantNames || '[]')
        .map((name) => name.trim().toLocaleLowerCase());

    joinForm.addEventListener('submit', (event) => {
        if (!existingNames.includes(nameInput.value.trim().toLocaleLowerCase())) return;

        event.preventDefault();
        nameError.textContent = 'That name has already joined. Add a last initial so everyone can tell you apart.';
        nameError.hidden = false;
        nameInput.focus();
    });

    nameInput.addEventListener('input', () => { nameError.hidden = true; });
}

const matchReveal = document.querySelector('[data-match-reveal]');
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
                recipient: matchReveal.querySelector('[data-match-name]').textContent,
                wishes: Array.from(details.querySelectorAll('.gift-wishes li'), (wish) => wish.textContent),
            });
        } catch {
            error.hidden = false;
        }
    });
}

if (matchReveal && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const matchName = matchReveal.querySelector('[data-match-name]');
    const matchLabel = matchReveal.querySelector('[data-match-label]');
    const matchDetails = document.querySelector('[data-match-details]');
    const recipientName = matchName.textContent;
    const label = matchLabel.textContent;

    matchReveal.classList.add('is-revealing');
    matchLabel.textContent = 'Unwrapping your match';
    matchName.textContent = '…';
    matchDetails.hidden = true;

    window.setTimeout(() => {
        matchReveal.classList.replace('is-revealing', 'is-revealed');
        matchLabel.textContent = label;
        matchName.textContent = recipientName;
        matchDetails.hidden = false;
    }, 1650);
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
