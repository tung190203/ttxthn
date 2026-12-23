<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation (OpenAPI 3.0) — Cổng thông tin xúc tiến đầu tư TP. Hà Nội</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        body { margin: 0; background: #fafafa; }
        .api-header { background: #0b4a9f; color: #fff; padding: 14px 24px; font-family: sans-serif; display: flex; align-items: center; justify-content: space-between; }
        .api-header h1 { margin: 0; font-size: 16px; font-weight: 700; }
        .api-header a { color: #dbeafe; font-size: 13px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="api-header">
        <h1>Tài liệu API (OpenAPI 3.0) — Cổng thông tin xúc tiến đầu tư TP. Hà Nội</h1>
        <a href="{{ route('api_docs_spec') }}" target="_blank" rel="noopener">Tải đặc tả OpenAPI YAML</a>
    </div>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = function () {
            window.ui = SwaggerUIBundle({
                url: "{{ route('api_docs_spec') }}",
                dom_id: '#swagger-ui',
                deepLinking: true,
                validatorUrl: null,
                presets: [
                    SwaggerUIBundle.presets.apis
                ],
                layout: "BaseLayout"
            });
        };
    </script>
</body>
</html>
