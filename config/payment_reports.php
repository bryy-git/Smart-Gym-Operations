<?php

return [
    'python' => env('PAYMENT_PDF_PYTHON', PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3'),
    'packages' => storage_path('app/payment-pdf-packages'),
];
