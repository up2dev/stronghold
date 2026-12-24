@include('scramble::docs')

<script>
    // Keeps the tokens received, and uses them where the page still has its placeholder.
    const sendRequest = window.fetch;

    window.fetch = async (url, options = {}) => {
        const headers = new Headers(options.headers);
        const pendingToken = sessionStorage.getItem('pending_token');
        const token = sessionStorage.getItem('token');
        let body = options.body;

        if (token && ['Bearer 123', null].includes(headers.get('Authorization'))) {
            headers.set('Authorization', `Bearer ${token}`);
        }

        if (pendingToken && typeof body === 'string') {
            body = body.replace(/("pending_token"\s*:\s*)"(string)?"/, `$1"${pendingToken}"`);
        }

        const response = await sendRequest(url, { ...options, headers, body });
        const { data } = await response.clone().json().catch(() => ({}));

        for (const name of ['pending_token', 'token']) {
            if (data?.[name]) sessionStorage.setItem(name, data[name]);
        }

        return response;
    };
</script>
