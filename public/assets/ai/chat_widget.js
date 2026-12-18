(function () {
    'use strict';

    var root = document.getElementById('imsAi');
    if (!root) return;

    var endpoint = root.getAttribute('data-endpoint') || '/ims/api/chat.php';
    var csrf = root.getAttribute('data-csrf') || '';
    var panel = document.getElementById('imsAiPanel');
    var toggle = document.getElementById('imsAiToggle');
    var closeBtn = document.getElementById('imsAiClose');
    var messages = document.getElementById('imsAiMessages');
    var form = document.getElementById('imsAiForm');
    var input = document.getElementById('imsAiInput');
    var sendBtn = document.getElementById('imsAiSend');
    if (!panel || !toggle || !messages || !form || !input || !sendBtn) return;

    var state = { busy: false, open: false, welcomed: false, typingRow: null };
    var CHIPS = ['Show Active courses', 'Find registrations with status Confirmed', 'List courses in ADGEA'];

    function make(tag, className, text) {
        var el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined && text !== null) el.textContent = String(text);
        return el;
    }

    function makeIcon(name, className) {
        var i = make('i', (className ? className + ' ' : '') + 'fa ' + name);
        i.setAttribute('aria-hidden', 'true');
        return i;
    }

    function scrollToBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function appendRow(role, node) {
        var row = make('div', 'ims-ai-row ' + role);
        row.appendChild(node);
        messages.appendChild(row);
        scrollToBottom();
        return row;
    }

    function addUserBubble(text) {
        appendRow('user', make('div', 'ims-ai-bubble', text));
    }

    function addAssistantBubble(text) {
        appendRow('assistant', make('div', 'ims-ai-bubble', text));
    }

    function renderLog(log) {
        if (!log || typeof log !== 'object') return null;
        var el = make('div', 'ims-ai-log');
        el.appendChild(makeIcon('fa-clipboard-check'));
        el.appendChild(make('span', '', 'Logged #' + String(log.id)));
        if (log.action) {
            el.appendChild(make('span', 'ims-ai-log-dot'));
            el.appendChild(make('code', '', log.action));
        }
        if (log.table_name) {
            el.appendChild(make('span', 'ims-ai-log-dot'));
            var rec = String(log.table_name) + (Number(log.record_id) > 0 ? ' #' + String(log.record_id) : '');
            el.appendChild(make('span', '', rec));
        }
        return el;
    }

    function renderNotice(block) {
        var kind = ['warning', 'error', 'rejected', 'info'].indexOf(block.kind) >= 0 ? block.kind : 'info';
        var box = make('div', 'ims-ai-notice ' + kind);
        var iconWrap = make('span', 'ims-ai-notice-icon');
        iconWrap.appendChild(makeIcon(kind === 'warning' ? 'fa-triangle-exclamation' : (kind === 'error' || kind === 'rejected' ? 'fa-circle-exclamation' : 'fa-circle-info')));
        box.appendChild(iconWrap);
        var body = make('div', 'ims-ai-notice-body');
        if (block.title) body.appendChild(make('p', 'ims-ai-notice-title', block.title));
        body.appendChild(make('p', 'ims-ai-notice-text', block.text || ''));
        var logEl = renderLog(block.log);
        if (logEl) body.appendChild(logEl);
        box.appendChild(body);
        appendRow('assistant', box);
    }

    function cellText(value) {
        if (value === null || value === undefined || value === '') return '—';
        return String(value);
    }

    function renderRecords(block) {
        var card = make('div', 'ims-ai-card');
        var head = make('div', 'ims-ai-card-head');
        head.appendChild(make('h3', 'ims-ai-card-title', block.title || 'Records'));
        card.appendChild(head);
        if (block.caption) card.appendChild(make('p', 'ims-ai-caption', block.caption));

        var columns = Array.isArray(block.columns) ? block.columns : [];
        var rows = Array.isArray(block.rows) ? block.rows : [];
        if (columns.length && rows.length) {
            var wrap = make('div', 'ims-ai-table-wrap');
            var table = make('table', 'ims-ai-table');
            var thead = document.createElement('thead');
            var headRow = document.createElement('tr');
            columns.forEach(function (col) {
                var th = document.createElement('th');
                th.scope = 'col';
                th.textContent = String(col.label || col.key || '');
                headRow.appendChild(th);
            });
            thead.appendChild(headRow);
            table.appendChild(thead);
            var tbody = document.createElement('tbody');
            rows.forEach(function (row) {
                var tr = document.createElement('tr');
                columns.forEach(function (col) {
                    tr.appendChild(make('td', '', cellText(row ? row[col.key] : '')));
                });
                tbody.appendChild(tr);
            });
            table.appendChild(tbody);
            wrap.appendChild(table);
            card.appendChild(wrap);
            if (block.has_more) {
                card.appendChild(make('p', 'ims-ai-more', 'Showing the first ' + rows.length + ' results. Add a more specific filter to narrow the list.'));
            }
        } else {
            card.appendChild(make('p', 'ims-ai-empty', 'No matching records.'));
        }
        var logEl = renderLog(block.log);
        if (logEl) card.appendChild(logEl);
        appendRow('assistant', card);
    }

    function renderFields(fields) {
        var list = make('div', 'ims-ai-fields');
        fields.forEach(function (field) {
            if (!field || typeof field !== 'object') return;
            var row = make('div', 'ims-ai-field');
            row.appendChild(make('span', 'ims-ai-field-label', field.label || ''));
            row.appendChild(make('span', 'ims-ai-field-value' + (field.strong ? ' strong' : ''), field.value || ''));
            list.appendChild(row);
        });
        return list;
    }

    function renderSuccess(block) {
        var card = make('div', 'ims-ai-card success');
        var head = make('div', 'ims-ai-success-head');
        var icon = make('span', 'ims-ai-status-icon success');
        icon.appendChild(makeIcon('fa-check'));
        head.appendChild(icon);
        var textWrap = make('div');
        textWrap.appendChild(make('h3', 'ims-ai-card-title', block.title || 'Done'));
        if (block.subtitle) textWrap.appendChild(make('p', 'ims-ai-card-sub', block.subtitle));
        head.appendChild(textWrap);
        card.appendChild(head);
        if (Array.isArray(block.fields) && block.fields.length) card.appendChild(renderFields(block.fields));
        var logEl = renderLog(block.log);
        if (logEl) card.appendChild(logEl);
        appendRow('assistant', card);
    }

    function renderCancelled(block) {
        var card = make('div', 'ims-ai-card cancelled');
        var head = make('div', 'ims-ai-success-head');
        var icon = make('span', 'ims-ai-status-icon cancelled');
        icon.appendChild(makeIcon('fa-ban'));
        head.appendChild(icon);
        var textWrap = make('div');
        textWrap.appendChild(make('h3', 'ims-ai-card-title', block.title || 'Cancelled'));
        textWrap.appendChild(make('p', 'ims-ai-card-sub', block.text || 'No change was made.'));
        head.appendChild(textWrap);
        card.appendChild(head);
        var logEl = renderLog(block.log);
        if (logEl) card.appendChild(logEl);
        appendRow('assistant', card);
    }

    function renderPending(block) {
        var preview = (block.preview && typeof block.preview === 'object') ? block.preview : {};
        var card = make('div', 'ims-ai-card pending');
        var token = typeof block.token === 'string' ? block.token : '';

        var head = make('div', 'ims-ai-card-head');
        head.appendChild(make('h3', 'ims-ai-card-title', preview.title || 'Confirm change'));
        var badge = make('span', 'ims-ai-badge');
        badge.appendChild(makeIcon('fa-clock'));
        badge.appendChild(document.createTextNode(' ' + (preview.badge || 'Needs confirmation')));
        head.appendChild(badge);
        card.appendChild(head);

        if (Array.isArray(preview.fields) && preview.fields.length) card.appendChild(renderFields(preview.fields));

        if (preview.current || preview.proposed) {
            var change = make('div', 'ims-ai-change');
            if (preview.current) {
                var cur = make('div', 'ims-ai-change-part');
                cur.appendChild(make('span', 'ims-ai-change-label', preview.current.label || 'Current'));
                cur.appendChild(make('span', 'ims-ai-change-value', preview.current.value || ''));
                change.appendChild(cur);
            }
            if (preview.current && preview.proposed) {
                var arrow = make('span', 'ims-ai-change-arrow');
                arrow.appendChild(makeIcon('fa-arrow-right'));
                change.appendChild(arrow);
            }
            if (preview.proposed) {
                var prop = make('div', 'ims-ai-change-part proposed');
                prop.appendChild(make('span', 'ims-ai-change-label', preview.proposed.label || 'Proposed'));
                prop.appendChild(make('span', 'ims-ai-change-value', preview.proposed.value || ''));
                change.appendChild(prop);
            }
            card.appendChild(change);
        }

        if (preview.note) card.appendChild(make('p', 'ims-ai-note', preview.note));

        var actions = make('div', 'ims-ai-actions');
        var confirmBtn = make('button', 'ims-ai-btn ims-ai-btn-primary');
        confirmBtn.type = 'button';
        confirmBtn.appendChild(makeIcon('fa-check'));
        confirmBtn.appendChild(document.createTextNode(' ' + (preview.confirm_label || 'Confirm change')));
        var cancelBtn = make('button', 'ims-ai-btn ims-ai-btn-ghost');
        cancelBtn.type = 'button';
        cancelBtn.appendChild(makeIcon('fa-xmark'));
        cancelBtn.appendChild(document.createTextNode(' ' + (preview.cancel_label || 'Cancel')));
        actions.appendChild(confirmBtn);
        actions.appendChild(cancelBtn);
        card.appendChild(actions);

        confirmBtn.addEventListener('click', function () { handleConfirmation(card, 'confirm', token); });
        cancelBtn.addEventListener('click', function () { handleConfirmation(card, 'cancel', token); });

        appendRow('assistant', card);
    }

    function renderBlocks(blocks) {
        if (!Array.isArray(blocks)) return;
        blocks.forEach(function (block) {
            if (!block || typeof block !== 'object') return;
            switch (block.type) {
                case 'text':
                    addAssistantBubble(block.text || '');
                    break;
                case 'records':
                    renderRecords(block);
                    break;
                case 'pending':
                    renderPending(block);
                    break;
                case 'success':
                    renderSuccess(block);
                    break;
                case 'cancelled':
                    renderCancelled(block);
                    break;
                case 'notice':
                    renderNotice(block);
                    break;
                default:
                    break;
            }
        });
        scrollToBottom();
    }

    function noticeBlock(kind, text, title) {
        return { type: 'notice', kind: kind, title: title || '', text: text || '' };
    }

    async function postJSON(payload) {
        var res;
        try {
            res = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrf
                },
                body: JSON.stringify(payload)
            });
        } catch (err) {
            return null;
        }
        var data = null;
        try {
            data = await res.json();
        } catch (err) {
            data = null;
        }
        if (!res.ok) {
            if (data && typeof data === 'object') {
                if (!Array.isArray(data.blocks) || !data.blocks.length) {
                    data.blocks = [noticeBlock('error', data.message || 'The request could not be completed.', 'Assistant error')];
                }
                return data;
            }
            return {
                ok: false,
                error: 'http_' + res.status,
                blocks: [noticeBlock('error', 'The assistant could not complete that request (' + res.status + ').', 'Assistant error')]
            };
        }
        if (!data || typeof data !== 'object') {
            return { ok: false, error: 'bad_response', blocks: [noticeBlock('error', 'The assistant returned an unreadable response. Please try again.', 'Assistant error')] };
        }
        return data;
    }

    function setBusy(busy) {
        state.busy = !!busy;
        sendBtn.disabled = state.busy;
    }

    function showTyping() {
        if (state.typingRow) return;
        var row = make('div', 'ims-ai-row assistant');
        var t = make('div', 'ims-ai-typing');
        t.appendChild(make('span'));
        t.appendChild(make('span'));
        t.appendChild(make('span'));
        row.appendChild(t);
        messages.appendChild(row);
        state.typingRow = row;
        scrollToBottom();
    }

    function hideTyping() {
        if (state.typingRow) {
            state.typingRow.remove();
            state.typingRow = null;
        }
    }

    async function handleConfirmation(card, action, token) {
        if (state.busy || card.classList.contains('is-resolved') || !token) return;
        var buttons = card.querySelectorAll('button');
        buttons.forEach(function (b) { b.disabled = true; });
        addUserBubble(action === 'confirm' ? 'Confirm change' : 'Cancel');
        setBusy(true);
        showTyping();
        var data = await postJSON({ action: action, token: token });
        hideTyping();
        setBusy(false);
        if (!data) {
            buttons.forEach(function (b) { b.disabled = false; });
            renderBlocks([noticeBlock('error', 'I could not reach the assistant. Check your connection and try again.', 'Connection problem')]);
            input.focus();
            return;
        }
        var retryable = data.ok === false && (data.error === 'write_failed' || data.error === 'server_error');
        if (retryable) {
            buttons.forEach(function (b) { b.disabled = false; });
        } else {
            card.classList.add('is-resolved');
            card.appendChild(make('p', 'ims-ai-more', action === 'confirm' ? 'Confirmed by you.' : 'Cancelled by you.'));
        }
        if (Array.isArray(data.blocks) && data.blocks.length) {
            renderBlocks(data.blocks);
        } else {
            renderBlocks([noticeBlock(data.ok === false ? 'error' : 'info', data.message || 'The request was processed.', 'IMS Assistant')]);
        }
        input.focus();
    }

    async function sendMessage(text) {
        text = String(text || '').trim();
        if (!text || state.busy) return;
        input.value = '';
        autoResize();
        addUserBubble(text);
        setBusy(true);
        showTyping();
        var data = await postJSON({ action: 'message', message: text });
        hideTyping();
        setBusy(false);
        if (!data) {
            renderBlocks([noticeBlock('error', 'I could not reach the assistant. Check your connection and try again.', 'Connection problem')]);
        } else if (Array.isArray(data.blocks) && data.blocks.length) {
            renderBlocks(data.blocks);
        } else {
            renderBlocks([noticeBlock('error', data.message || 'The assistant could not complete that request.', 'Assistant error')]);
        }
        input.focus();
    }

    function renderWelcome() {
        if (state.welcomed) return;
        state.welcomed = true;
        addAssistantBubble("Hi! I'm the IMS Assistant. I can look up participants, courses and registrations, and propose a status change or new registration for you to confirm.");
        var chips = make('div', 'ims-ai-chips');
        CHIPS.forEach(function (text) {
            var chip = make('button', 'ims-ai-chip', text);
            chip.type = 'button';
            chip.addEventListener('click', function () { sendMessage(text); });
            chips.appendChild(chip);
        });
        appendRow('assistant', chips);
    }

    function openPanel() {
        if (state.open) return;
        state.open = true;
        renderWelcome();
        panel.hidden = false;
        root.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close IMS Assistant');
        scrollToBottom();
        window.setTimeout(function () { input.focus(); }, 30);
    }

    function closePanel() {
        if (!state.open) return;
        state.open = false;
        panel.hidden = true;
        root.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open IMS Assistant');
        toggle.focus();
    }

    function autoResize() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 120) + 'px';
    }

    toggle.addEventListener('click', function () { if (state.open) closePanel(); else openPanel(); });
    if (closeBtn) closeBtn.addEventListener('click', closePanel);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && state.open) closePanel();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    input.addEventListener('input', autoResize);

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (!state.busy) sendMessage(input.value);
        }
    });

    root._imsAi = { sendMessage: sendMessage, openPanel: openPanel, closePanel: closePanel };
})();
