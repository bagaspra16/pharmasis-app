{{-- Keeps the page's CSRF token fresh on long-lived tabs and transparently
     retries a same-origin mutating fetch() ONCE on HTTP 419 (expired token).
     Server-side CSRF verification remains 100% enforced. --}}
<script>
(() => {
    const baseFetch = window.fetch.bind(window);
    const MUTATING = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);
    const IDLE_REFRESH_MS = 5 * 60 * 1000;
    const PERIODIC_REFRESH_MS = 15 * 60 * 1000;

    let lastRefreshAt = Date.now();
    let inflightRefresh = null;

    const getMetaToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const setToken = (token) => {
        if (!token || typeof token !== 'string') return;
        let meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', token);
        }
        document.querySelectorAll('input[name="_token"]').forEach((el) => {
            el.value = token;
        });
        lastRefreshAt = Date.now();
    };

    const refreshToken = () => {
        if (!inflightRefresh) {
            inflightRefresh = baseFetch('/csrf-token', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((res) => (res.ok ? res.json() : null))
                .then((data) => {
                    if (data && typeof data.token === 'string' && data.token) {
                        setToken(data.token);
                        return data.token;
                    }
                    return null;
                })
                .catch(() => null)
                .finally(() => {
                    inflightRefresh = null;
                });
        }
        return inflightRefresh;
    };

    const withFreshToken = (init, token) => {
        const nextInit = { ...(init || {}) };
        const headers = new Headers(nextInit.headers || undefined);
        headers.set('X-CSRF-TOKEN', token);
        nextInit.headers = headers;

        if (nextInit.body instanceof FormData && nextInit.body.has('_token')) {
            nextInit.body.set('_token', token);
        } else if (nextInit.body instanceof URLSearchParams && nextInit.body.has('_token')) {
            nextInit.body.set('_token', token);
        }

        return nextInit;
    };

    window.pharmasisCsrf = {
        getToken: getMetaToken,
        refresh: refreshToken,
    };

    // Transparent single-retry wrapper for same-origin mutating fetch calls returning 419.
    window.fetch = async (input, init) => {
        const rawUrl = typeof input === 'string' ? input : (input && input.url ? input.url : '');
        const url = new URL(rawUrl || location.href, location.href);
        const method = String((init && init.method) || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        const isSameOrigin = url.origin === location.origin;
        const canRetry = isSameOrigin && MUTATING.has(method) && url.pathname !== '/csrf-token';

        // If caller passed a Request object with a body, clone before first send so a 419 retry can reuse it.
        const retryRequest = canRetry && (input instanceof Request) && !init ? input.clone() : null;

        const response = await baseFetch(input, init);
        if (!canRetry || response.status !== 419) {
            return response;
        }

        const freshToken = await refreshToken();
        if (!freshToken) {
            return response;
        }

        if (retryRequest) {
            const headers = new Headers(retryRequest.headers);
            headers.set('X-CSRF-TOKEN', freshToken);
            return baseFetch(new Request(retryRequest, { headers }));
        }

        if (input instanceof Request) {
            // Merged Request + init: rebuild cleanly with fresh header.
            const headers = new Headers(init?.headers || input.headers);
            headers.set('X-CSRF-TOKEN', freshToken);
            return baseFetch(input.url, withFreshToken({ ...init, method, headers }, freshToken));
        }

        return baseFetch(input, withFreshToken(init, freshToken));
    };

    // Refresh stale CSRF tokens silently when user returns to an idle tab or periodically.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() - lastRefreshAt >= IDLE_REFRESH_MS) {
            refreshToken();
        }
    });

    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            refreshToken();
        }
    }, PERIODIC_REFRESH_MS);

    // Refresh hidden _token fields right before classic HTML form submissions if idle.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const tokenInput = form.querySelector('input[name="_token"]');
        if (tokenInput) {
            const latest = getMetaToken();
            if (latest) tokenInput.value = latest;
        }
    }, true);
})();
</script>
