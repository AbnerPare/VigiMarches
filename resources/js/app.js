import './bootstrap';

const worker = document.querySelector('meta[name="sw"]')?.content;

if (worker && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register(worker);
    });
}
