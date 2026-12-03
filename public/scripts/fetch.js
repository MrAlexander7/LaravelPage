document.addEventListener('DOMContentLoaded', () => {
    const ipDisplay = document.getElementById('ip-display');
    if (!ipDisplay) {
        return;
    }

    fetch('https://api.ipify.org/?format=json')
        .then((response) => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            return response.json();
        })
        .then((data) => {
            if (data && data.ip) {
                ipDisplay.textContent = `Ваша IP-адреса: ${data.ip}`;
            }
        })
        .catch((error) => {
            // Keep server-rendered fallback text intact when external lookup fails.
            console.warn('Не вдалося отримати IP-адресу з ipify:', error);
        });
});
