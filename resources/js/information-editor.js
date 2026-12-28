function enableOrdering(form) {
    const rows = form.querySelector('tbody');
    const status = form.querySelector('[role="status"]');
    if (!status) return;

    function updateOrder() {
        for (const row of rows.rows) {
            row.querySelector('[data-move="up"]').disabled = !row.previousElementSibling;
            row.querySelector('[data-move="down"]').disabled = !row.nextElementSibling;
        }
        status.textContent = 'Order changed. Save to publish.';
    }

    updateOrder();
    status.textContent = '';
    rows.addEventListener('click', event => {
        const button = event.target.closest('[data-move]');
        if (!button) return;
        const row = button.closest('tr');
        if (button.dataset.move === 'up') {
            row.previousElementSibling.before(row);
        } else {
            row.nextElementSibling.after(row);
        }
        updateOrder();
        (button.disabled ? row.querySelector('button:enabled') : button).focus();
    });

    let dragging;
    rows.addEventListener('dragstart', event => {
        if (!event.target.matches('[draggable]')) return;
        dragging = event.target.closest('tr');
        event.dataTransfer.setData('text/plain', dragging.querySelector('input').value);
        event.dataTransfer.effectAllowed = 'move';
        dragging.classList.add('opacity-50');
    });
    rows.addEventListener('dragover', event => {
        if (dragging) event.preventDefault();
    });
    rows.addEventListener('drop', event => {
        if (!dragging) return;
        event.preventDefault();
        const target = event.target.closest('tr');
        if (!target || target === dragging) return;
        if (target.rowIndex < dragging.rowIndex) target.before(dragging);
        else target.after(dragging);
        updateOrder();
    });
    rows.addEventListener('dragend', () => {
        dragging?.classList.remove('opacity-50');
        dragging = null;
    });
}

function formatSelection(field, action) {
    let start = field.selectionStart;
    let end = field.selectionEnd;
    let replacement;
    let offset = 0;
    let length;
    if (['bold', 'italic', 'link'].includes(action)) {
        const marker = { bold: '**', italic: '*', link: '[' }[action];
        const selected = field.value.slice(start, end) || (action === 'link' ? 'Link text' : 'Text');
        const url = action === 'link' ? window.prompt('Link URL', 'https://') : null;
        if (action === 'link' && !url) return;
        replacement = marker + selected + (url ? '](' + url.trim() + ')' : marker);
        offset = marker.length;
        length = selected.length;
    } else {
        start = field.value.slice(0, start).lastIndexOf('\n') + 1;
        const nextBreak = field.value.indexOf('\n', end);
        if (end === start || field.value[end - 1] !== '\n') {
            end = nextBreak < 0 ? field.value.length : nextBreak;
        } else {
            end--;
        }
        const lines = field.value.slice(start, end).split('\n');
        replacement = lines.map((line, index) => {
            const prefix = { heading: '### ', bullet: '- ', number: (index + 1) + '. ', quote: '> ' }[action];
            return prefix + line.replace(/^(?:#{1,6}|-|\d+\.|>)\s+/, '');
        }).join('\n');
        offset = replacement.length;
        length = 0;
    }
    field.focus();
    field.setRangeText(replacement, start, end);
    field.setSelectionRange(start + offset, start + offset + length);
    field.dispatchEvent(new Event('input', { bubbles: true }));
}

function enableEditor(editor) {
    const field = editor.querySelector('textarea');
    const toggle = editor.querySelector('[data-preview]');
    const preview = editor.querySelector('.article-content');
    function showPreview(open) {
        preview.hidden = !open;
        toggle.textContent = open ? 'Close preview' : 'Preview';
        toggle.setAttribute('aria-expanded', String(open));
    }
    field.addEventListener('input', () => showPreview(false));
    editor.querySelectorAll('[data-format]').forEach(button => {
        button.addEventListener('click', () => formatSelection(field, button.dataset.format));
    });
    field.addEventListener('keydown', event => {
        const action = { b: 'bold', i: 'italic', k: 'link' }[event.key];
        if (action && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            formatSelection(field, action);
        }
    });
    toggle.addEventListener('click', async () => {
        showPreview(preview.hidden);
        if (preview.hidden) return;
        preview.textContent = 'Enter some text to preview.';
        if (!field.value.trim()) return;
        toggle.disabled = true;
        preview.textContent = 'Loading preview…';
        try {
            const response = await fetch(editor.dataset.articleEditor, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': field.form.elements._token.value,
                },
                body: JSON.stringify({ body: field.value }),
            });
            if (!response.ok) throw new Error();
            preview.innerHTML = (await response.json()).html;
        } catch {
            preview.textContent = 'Preview unavailable. Check the text length and try again.';
        } finally {
            toggle.disabled = false;
        }
    });
}

document.querySelectorAll('[data-section-order]').forEach(enableOrdering);
document.querySelectorAll('[data-article-editor]').forEach(enableEditor);
