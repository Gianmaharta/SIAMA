<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>API Documentation - SIAMA</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui.css" />
    <style>
        body {
            margin: 0;
            padding: 0;
        }
        .swagger-auth-note {
            background: #eff6ff;
            border-bottom: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .swagger-auth-note code {
            background: #dbeafe;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 12px;
        }
        .swagger-auth-note a {
            color: #1d4ed8;
            font-weight: 600;
            text-decoration: none;
        }
        .swagger-auth-note a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="swagger-auth-note">
        <span>
            <strong>Info Try It Out:</strong> Untuk menguji endpoint terproteksi, jalankan <code>POST /login/process</code> (isi <code>email</code> &amp; <code>password</code>) atau login melalui tab baru. Cookie sesi (<code>ci_session</code>) dan token CSRF dikirim otomatis.
        </span>
        <a href="<?= base_url('/login') ?>" target="_blank" rel="noopener">Buka Halaman Login &rarr;</a>
    </div>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-bundle.js" crossorigin></script>
    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-standalone-preset.js" crossorigin></script>
    <script>
        function getCookieValue(name) {
            const prefix = name + '=';
            const parts = document.cookie ? document.cookie.split(';') : [];
            for (let i = 0; i < parts.length; i++) {
                const c = parts[i].trim();
                if (c.indexOf(prefix) === 0) {
                    return decodeURIComponent(c.substring(prefix.length));
                }
            }
            return '';
        }

        window.onload = () => {
            window.ui = SwaggerUIBundle({
                url: '<?= base_url('/swagger/json') ?>',
                dom_id: '#swagger-ui',
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                layout: "StandaloneLayout",
                validatorUrl: null,
                withCredentials: true,
                persistAuthorization: true,
                requestInterceptor: (req) => {
                    req.credentials = 'include';
                    const csrfToken = getCookieValue('csrf_cookie_name');
                    if (csrfToken && req.headers) {
                        req.headers['X-CSRF-TOKEN'] = csrfToken;
                    }
                    return req;
                },
            });
        };
    </script>
</body>
</html>
