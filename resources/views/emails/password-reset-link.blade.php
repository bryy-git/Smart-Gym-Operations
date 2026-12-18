<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reset your password</title>
</head>
<body>
    <h1>Reset your password</h1>
    <p>Use the link below to choose a new SmartGym password. The link expires in {{ (int) config('auth.passwords.users.expire', 60) }} minutes.</p>
    <p><a href="{{ $resetUrl }}">Reset password</a></p>
    <p>If you did not request this, you can ignore this email.</p>
    <p>SmartGym Operations</p>
</body>
</html>
