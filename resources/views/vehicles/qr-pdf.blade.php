<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vehicle QR Code</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f1f3d; text-align: center; }
        h1 { font-size: 22px; margin: 50px 0 10px; }
        p { font-size: 14px; margin: 0 0 32px; }
        img { width: 390px; height: 390px; }
    </style>
</head>
<body>
    <h1>Vehicle QR Code</h1>
    <p>{{ $identifier }}</p>
    <img src="data:image/png;base64,{{ $qrImage }}" alt="Vehicle QR code">
</body>
</html>
