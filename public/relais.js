const form = document.getElementById('relais-form');
const status = document.getElementById('relais-status');
const dbName = 'vigimarches-relais';

function openDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(dbName, 1);
        request.onupgradeneeded = () => request.result.createObjectStore('queue', { autoIncrement: true });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function enqueue(entry) {
    const db = await openDb();
    await new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readwrite');
        tx.objectStore('queue').add(entry);
        tx.oncomplete = resolve;
        tx.onerror = () => reject(tx.error);
    });
}

async function pending() {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readonly');
        const request = tx.objectStore('queue').getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function clearQueue() {
    const db = await openDb();
    await new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readwrite');
        tx.objectStore('queue').clear();
        tx.oncomplete = resolve;
        tx.onerror = () => reject(tx.error);
    });
}

async function send(entry) {
    const body = new FormData();
    body.append('photo', entry.photo, entry.filename);
    body.append('place', entry.place);
    body.append('note', entry.note);
    body.append('captured_at', entry.captured_at);
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const response = await fetch('relais', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
        body,
    });
    if (!response.ok) {
        throw new Error('Envoi refusé');
    }
}

async function flush() {
    if (!navigator.onLine) {
        return;
    }
    const entries = await pending();
    if (entries.length === 0) {
        return;
    }
    for (const entry of entries) {
        await send(entry);
    }
    await clearQueue();
    status.textContent = 'File locale envoyée.';
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const data = new FormData(form);
    const file = data.get('photo');
    const entry = {
        photo: file,
        filename: file.name || 'avis.jpg',
        place: data.get('place') || '',
        note: data.get('note') || '',
        captured_at: new Date().toISOString(),
    };

    try {
        if (!navigator.onLine) {
            throw new Error('hors ligne');
        }
        await send(entry);
        status.textContent = 'Avis transmis.';
        form.reset();
    } catch (error) {
        await enqueue(entry);
        status.textContent = 'Enregistré sur l’appareil. L’envoi reprendra avec le réseau.';
        form.reset();
    }
});

window.addEventListener('online', () => {
    flush().catch(() => {});
});

flush().catch(() => {});
