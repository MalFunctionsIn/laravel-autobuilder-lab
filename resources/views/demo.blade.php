<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AutoBuilder Live Demo</title>
    <style>
        :root {
            --bg: #f5f6f8; --card: #ffffff; --ink: #1d2433; --muted: #6b7385; --line: #e3e6ec;
            --brand: #2f5bea; --ok: #1f9d55; --ok-bg: #e7f6ee; --info: #2f5bea; --info-bg: #eaf0ff;
            --warn: #b7791f; --warn-bg: #fdf3e1; --bad: #c53030; --bad-bg: #fdeaea;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 17px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        header { display: flex; align-items: center; gap: 16px; padding: 18px 28px; background: var(--card); border-bottom: 1px solid var(--line); flex-wrap: wrap; }
        header h1 { margin: 0; font-size: 24px; }
        header .sub { color: var(--muted); font-size: 15px; }
        header .spacer { flex: 1; }
        a.btn, button { font: inherit; font-size: 15px; border-radius: 8px; padding: 9px 16px; border: 1px solid var(--line); background: var(--card); color: var(--ink); cursor: pointer; text-decoration: none; }
        button.primary { background: var(--brand); border-color: var(--brand); color: #fff; font-weight: 600; }
        main { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 24px; padding: 24px 28px; }
        @media (max-width: 900px) { main { grid-template-columns: 1fr; padding: 16px; } }
        section { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 22px; }
        h2 { margin: 0 0 14px; font-size: 20px; display: flex; align-items: center; gap: 10px; }
        .live-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--ok); animation: pulse 1.5s infinite; }
        @keyframes pulse { 50% { opacity: .3; } }
        form { display: grid; gap: 12px; }
        label { font-size: 14px; color: var(--muted); display: grid; gap: 4px; }
        input { font: inherit; padding: 10px 12px; border: 1px solid var(--line); border-radius: 8px; }
        .quick { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px; }
        .quick span { color: var(--muted); font-size: 14px; align-self: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 15px; }
        th, td { text-align: left; padding: 9px 6px; border-bottom: 1px solid var(--line); }
        th { color: var(--muted); font-weight: 500; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
        td.num { font-variant-numeric: tabular-nums; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 13px; font-weight: 600; }
        .badge.pending { background: var(--line); color: var(--muted); }
        .badge.priority { background: var(--bad-bg); color: var(--bad); }
        .alerts { display: grid; gap: 10px; }
        .alert { border-left: 5px solid var(--info); background: var(--info-bg); border-radius: 8px; padding: 12px 14px; }
        .alert.success { border-color: var(--ok); background: var(--ok-bg); }
        .alert.warning { border-color: var(--warn); background: var(--warn-bg); }
        .alert.danger { border-color: var(--bad); background: var(--bad-bg); }
        .alert .title { font-weight: 700; }
        .alert .meta { color: var(--muted); font-size: 13px; }
        .alert.new { animation: flash 1.2s ease-out; }
        @keyframes flash { from { transform: scale(1.03); box-shadow: 0 0 0 4px rgba(47, 91, 234, .25); } to { transform: none; box-shadow: none; } }
        .empty { color: var(--muted); padding: 24px 0; text-align: center; }
        .error { color: var(--bad); font-size: 14px; min-height: 1em; }
    </style>
</head>
<body>
<header>
    <div>
        <h1>Laravel AutoBuilder: Live Demo</h1>
        <div class="sub">The shop below has <strong>no alert code</strong>. Every alert on the right comes from a flow built in AutoBuilder.</div>
    </div>
    <div class="spacer"></div>
    <a class="btn" href="/autobuilder" target="_blank" rel="noopener">Open AutoBuilder ↗</a>
    <button type="button" id="reset">Reset demo</button>
</header>

<main>
    <section>
        <h2>Place an order</h2>
        <form id="order-form">
            <label>Customer name <input name="customer_name" value="Priya Sharma" required></label>
            <label>Email <input name="email" type="email" value="priya@example.test" required></label>
            <label>Order total (₹) <input name="total" type="number" min="1" value="2500" required></label>
            <button type="submit" class="primary">Place order</button>
            <div class="quick">
                <span>Quick:</span>
                <button type="button" data-total="800">₹800</button>
                <button type="button" data-total="2500">₹2,500</button>
                <button type="button" data-total="12000">₹12,000</button>
            </div>
            <div class="error" id="error"></div>
        </form>

        <table>
            <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
            <tbody id="orders"><tr><td colspan="4" class="empty">No orders yet</td></tr></tbody>
        </table>
    </section>

    <section>
        <h2><span class="live-dot"></span> Live alerts <span class="sub">(written by AutoBuilder)</span></h2>
        <div class="alerts" id="alerts"><div class="empty">Waiting for the first alert…</div></div>
    </section>
</main>

<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const form = document.getElementById('order-form');
    const errorBox = document.getElementById('error');
    const seenAlertIds = new Set();
    let firstLoad = true;

    const rupees = (n) => '₹' + Number(n).toLocaleString('en-IN');
    const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function placeOrder(total) {
        errorBox.textContent = '';
        const data = Object.fromEntries(new FormData(form));
        if (total) { data.total = total; }
        const response = await fetch('{{ route('demo.orders.store') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(data),
        });
        if (!response.ok) {
            const body = await response.json().catch(() => ({}));
            errorBox.textContent = body.message || ('Request failed: ' + response.status);
        }
        refresh();
    }

    form.addEventListener('submit', (event) => { event.preventDefault(); placeOrder(); });
    document.querySelectorAll('[data-total]').forEach((button) => {
        button.addEventListener('click', () => placeOrder(button.dataset.total));
    });

    document.getElementById('reset').addEventListener('click', async () => {
        await fetch('{{ route('demo.reset') }}', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
        seenAlertIds.clear();
        refresh();
    });

    async function refresh() {
        const response = await fetch('{{ route('demo.feed') }}', { headers: { 'Accept': 'application/json' } });
        if (!response.ok) { return; }
        const { orders, alerts } = await response.json();

        document.getElementById('orders').innerHTML = orders.length
            ? orders.map((o) => `<tr><td>${o.id}</td><td>${escapeHtml(o.customer_name)}</td><td class="num">${rupees(o.total)}</td><td><span class="badge ${escapeHtml(o.status)}">${escapeHtml(o.status)}</span></td></tr>`).join('')
            : '<tr><td colspan="4" class="empty">No orders yet</td></tr>';

        document.getElementById('alerts').innerHTML = alerts.length
            ? alerts.map((a) => {
                const isNew = !firstLoad && !seenAlertIds.has(a.id);
                seenAlertIds.add(a.id);
                const time = new Date(a.created_at).toLocaleTimeString();
                return `<div class="alert ${escapeHtml(a.level)}${isNew ? ' new' : ''}"><div class="title">${escapeHtml(a.title)}</div><div>${escapeHtml(a.message)}</div><div class="meta">${time}</div></div>`;
            }).join('')
            : '<div class="empty">Waiting for the first alert…</div>';

        firstLoad = false;
    }

    refresh();
    setInterval(refresh, 1500);
</script>
</body>
</html>
