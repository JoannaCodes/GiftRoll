export function downloadMatchImage({ title, recipient, wishes }) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    const theme = getComputedStyle(document.body);
    const color = (token) => theme.getPropertyValue(token).trim();
    const lines = [];
    const inset = 96;
    let y = 108;

    function addText(text, { font, fill, height, indent = 0, width = 768 - indent }) {
        context.font = font;
        let line = '';

        const addLine = () => {
            lines.push({ text: line.trimEnd(), font, fill, x: inset + indent, y });
            y += height;
            line = '';
        };

        for (const word of text.trim().split(/\s+/u)) {
            if (line && context.measureText(line + word).width > width) addLine();

            for (const character of word) {
                if (line && context.measureText(line + character).width > width) addLine();
                line += character;
            }

            line += ' ';
        }

        if (line) addLine();
    }

    const body = { font: '30px system-ui', fill: color('--ink'), height: 44 };
    const label = { font: '600 24px system-ui', fill: color('--accent-dark'), height: 34, width: 555 };
    addText(title, label);
    y += 28;
    addText('Your match', label);
    y += 4;
    addText(recipient, { font: 'bold 78px Georgia', fill: body.fill, height: 92, width: 555 });
    const panelBottom = y + 38;
    y = panelBottom + 35;
    addText('Wish list', { font: 'bold 40px Georgia', fill: body.fill, height: 54 });
    y += 10;

    const wishRows = [];
    if (wishes.length) {
        for (const wish of wishes) {
            wishRows.push(y);
            y += 15;
            addText(wish, { ...body, indent: 34 });
            y += 15;
        }
    } else {
        addText('No wishes added.', body);
    }

    canvas.width = 960;
    canvas.height = y + 72;
    context.fillStyle = color('--paper');
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = color('--card');
    context.beginPath();
    context.roundRect(36, 36, 888, canvas.height - 72, 30);
    context.fill();
    context.strokeStyle = color('--line');
    context.lineWidth = 2;
    context.stroke();

    context.fillStyle = color('--accent-soft');
    context.beginPath();
    context.roundRect(54, 54, 852, panelBottom - 54, 20);
    context.fill();

    context.save();
    context.translate(758, 170);
    context.rotate(-Math.PI / 15);
    context.strokeStyle = label.fill;
    context.lineWidth = 4;
    context.lineJoin = 'round';
    context.strokeRect(-46, 12, 92, 61);
    context.strokeRect(-54, -10, 108, 22);
    context.beginPath();
    context.moveTo(0, 73);
    context.lineTo(0, -10);
    context.bezierCurveTo(-68, -8, -39, -66, 0, -10);
    context.bezierCurveTo(39, -66, 68, -8, 0, -10);
    context.stroke();
    context.restore();

    for (const row of wishRows) {
        context.fillStyle = color('--line');
        context.fillRect(inset, row, 768, 2);
        context.fillStyle = label.fill;
        context.beginPath();
        context.arc(inset + 8, row + 35, 4, 0, Math.PI * 2);
        context.fill();
    }

    context.textBaseline = 'top';

    for (const line of lines) {
        context.font = line.font;
        context.fillStyle = line.fill;
        context.fillText(line.text, line.x, line.y);
    }

    const link = document.createElement('a');
    link.download = 'giftroll-match.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
}
