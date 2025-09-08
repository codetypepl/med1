<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Medical Results Management System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="initial-loader" style="position: fixed; inset: 0; background: #f9fafb; display: flex; align-items: center; justify-content: center;">
        <div style="text-align: center;">
            <div style="width: 48px; height: 48px; border: 2px solid #e5e7eb; border-top: 2px solid #3b82f6; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 16px;"></div>
            <p style="color: #6b7280;">Loading Medical Results System...</p>
        </div>
    </div>
    
    <div id="app"></div>

    <script>
        window.App = {
            name: 'Medical Results Management System',
            env: '{{ app()->environment() }}',
            url: '{{ config('app.url') }}',
            csrf: '{{ csrf_token() }}',
            api: {
                baseUrl: '{{ config('app.url') }}/api',
                timeout: 30000
            }
        };
    </script>

    <style>
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</body>
</html>