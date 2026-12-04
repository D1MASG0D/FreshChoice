// Sends messages without reloading and checks for new ones every 5 seconds.
(function () {
    const box = document.getElementById('chat-box');
    const form = document.getElementById('chat-form');
    if (!box || !form) return;

    let lastId = Number(box.dataset.last) || 0;
    let busy = false;

    function addMessage(m) {
        const empty = document.getElementById('chat-empty');
        if (empty) empty.remove();

        const row = document.createElement('div');
        row.className = 'chat-msg' + (m.mine ? ' mine' : '');

        const meta = document.createElement('div');
        meta.className = 'chat-meta';
        meta.textContent = m.name + (m.manager ? ' · manager' : '') + ' ' + m.time;

        const body = document.createElement('div');
        body.className = 'chat-body';
        body.textContent = m.body;

        row.append(meta, body);
        box.appendChild(row);
    }

    function scrollDown() {
        box.scrollTop = box.scrollHeight;
    }

    async function poll() {
        if (busy) return;
        busy = true;

        try {
            // group chat sends ?group=, private messages already have ?with= in the url
            let url = box.dataset.pollUrl + (box.dataset.pollUrl.includes('?') ? '&' : '?');
            if (box.dataset.group) url += 'group=' + box.dataset.group + '&';
            url += 'after=' + lastId;
            const res = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
            if (!res.ok) return;

            const data = await res.json();
            const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 60;

            data.messages.forEach(function (m) {
                if (m.id > lastId) {
                    addMessage(m);
                    lastId = m.id;
                }
            });

            if (data.messages.length && atBottom) scrollDown();
        } catch (e) {
            // network hiccup, next poll tries again
        } finally {
            busy = false;
        }
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const input = form.elements.body;
        const button = form.querySelector('button');
        if (input.value.trim() === '') return;

        button.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'fetch' }
            });

            if (res.ok) {
                input.value = '';
                await poll();
                scrollDown();
            } else {
                const data = await res.json().catch(function () { return {}; });
                alert(data.error || 'The message could not be sent. Reload the page and try again.');
            }
        } catch (e) {
            alert('No connection. Try again in a moment.');
        } finally {
            button.disabled = false;
            input.focus();
        }
    });

    scrollDown();
    setInterval(poll, 5000);
})();
