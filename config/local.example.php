<?php
// Sao chép thành local.php rồi chỉnh thông tin riêng. Không commit local.php.
putenv('CINEX_DB_HOST=127.0.0.1');
putenv('CINEX_DB_PORT=3306'); // Laragon thường là 3306 hoặc 3307
putenv('CINEX_DB_NAME=cinex');
putenv('CINEX_DB_USER=root');
putenv('CINEX_DB_PASS=');
putenv('CINEX_GEMINI_API_KEY=');

// Tùy chọn, chỉ dùng nếu URL tự nhận sai:
// putenv('CINEX_BASE_URL=http://localhost/webphim/cineX');
