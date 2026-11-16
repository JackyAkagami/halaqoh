# Middleware

Authentication bearer JWT yang memuat principal dari database, authorization role, CORS allowlist, dan limiter login per alamat remote. Handler/service tetap harus menerapkan authorization tingkat resource.

Middleware membandingkan role, profil guru, dan token version terhadap data terbaru. Logout dan perubahan kredensial menaikkan token version sehingga access token lama ditolak segera; refresh token dirotasi dan dicabut dari database.
