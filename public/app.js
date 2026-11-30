const amountEl = document.getElementById('amount');
const clickPowEl = document.getElementById('clickPower');
const perSecEl = document.getElementById('perSecond');
const statusEl = document.getElementById('status');
const buyButtons = document.querySelectorAll('.buy');

const GETAL_EENHEDEN = [
    [1e33, 'dec'],
    [1e30, 'non'],
    [1e27, 'oct'],
    [1e24, 'sept'],
    [1e21, 'sext'],
    [1e18, 'quint'],
    [1e15, 'quad'],
    [1e12, 'tril'],
    [1e9, 'bil'],
    [1e6, 'mil'],
];

/** 1000000 => "1mil", 1234567 => "1.23mil", 1e9 => "1bil". */
function formatGetal(waarde) {
    const getal = Math.floor(Number(waarde) || 0);
    const abs = Math.abs(getal);

    if (abs < 1e6) return String(getal);

    for (const [deler, suffix] of GETAL_EENHEDEN) {
        if (abs >= deler) {
            const afgekapt = Math.floor((getal / deler) * 100 + 1e-9) / 100;
            return afgekapt + suffix;
        }
    }

    return String(getal);
}


async function send(action, extra = {}) {
    const body = new FormData();
    body.append('action', action);
    for (const [k, v] of Object.entries(extra)) body.append(k, v);

    const res = await fetch('', { method: 'POST', body });
    const text = await res.text();

    try {
        return { ok: res.ok, data: JSON.parse(text) };
    } catch (e) {
        console.error('Geen geldige JSON:\n', text);
        throw new Error('Server gaf geen geldige JSON terug');
    }
}

function updateShopKosten(costs) {
    if (!costs) return;

    buyButtons.forEach(btn => {
        const kost = costs[btn.dataset.item];
        if (kost === undefined) return;

        const tekst = `${btn.dataset.item} — ${formatGetal(kost)} 🍪`;
        if (btn.textContent !== tekst) btn.textContent = tekst;
    });
}

function updateUI(data) {
    if (data.amount !== undefined) amountEl.textContent = formatGetal(data.amount);
    if (data.clickPower !== undefined) clickPowEl.textContent = formatGetal(data.clickPower);
    if (data.perSecond !== undefined) perSecEl.textContent = formatGetal(data.perSecond);
    updateShopKosten(data.costs);
}


function toonStatus(tekst, soort = 'info') {
    statusEl.textContent = tekst;
    statusEl.dataset.soort = soort;
    setTimeout(() => { statusEl.textContent = ''; }, 2500);
}

async function metKnopUit(btn, fn) {
    btn.disabled = true;
    try { return await fn(); }
    finally { btn.disabled = false; }
}

// --- Click ---
document.getElementById('cookieClick').addEventListener('click', (e) =>
    metKnopUit(e.currentTarget, async () => {
        try {
            const { data } = await send('click');
            updateUI(data);
        } catch (err) {
            toonStatus(err.message, 'error');
        }
    })
);

// --- Buy ---
document.querySelectorAll('.buy').forEach(btn => {
    btn.addEventListener('click', () => metKnopUit(btn, async () => {
        try {
            const { ok, data } = await send('buy', { name: btn.dataset.item });
            if (!ok || data.error) {
                toonStatus(data.error ?? 'Aankoop mislukt', 'error');
                updateUI(data);
                return;
            }
            updateUI(data);
            toonStatus(`${btn.dataset.item} gekocht!`, 'success');
        } catch (err) {
            toonStatus(err.message, 'error');
        }
    }));
});

// --- Live update (elke seconde passieve inkomsten ophalen) ---
setInterval(async () => {
    try {
        const { data } = await send('tick');
        updateUI(data);
    } catch (e) {
        // stil falen — anders spamt de console
    }
}, 1000);