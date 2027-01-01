const currentPage = window.location.pathname;

const trackingData = new URLSearchParams({
    page: currentPage
});

fetch('/Sadhana(046)/track.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: trackingData.toString(),
    credentials: 'same-origin',
    keepalive: true
});