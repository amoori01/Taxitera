(function () {
  'use strict';

  const baseUrl = (window.TaxiTeraConfig?.apiBaseUrl || 'http://localhost:8080/api').replace(/\/$/, '');
  const status = document.getElementById('api-status');

  fetch(`${baseUrl}/health`, { headers: { Accept: 'application/json' } })
    .then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      return response.json();
    })
    .then(() => {
      status.textContent = 'API is reachable. Feature endpoints are not configured yet.';
    })
    .catch(() => {
      status.textContent = 'API is not reachable. Start Docker Compose and check the API URL.';
    });
})();
