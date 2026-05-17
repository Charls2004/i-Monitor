<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Role Page</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <div class="role-card">
        <h1>Admin Access</h1>
        <p>This page is available only to admin users.</p>
        <a href="{{ route('dashboard') }}">Back to Dashboard</a>
    </div>
</body>
</html>
