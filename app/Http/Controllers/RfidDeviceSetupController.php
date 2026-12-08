<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class RfidDeviceSetupController extends Controller
{
    public function __invoke(): View
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $endpoint = str_starts_with($appUrl, 'https://')
            ? $appUrl.route('rfid.scans', absolute: false)
            : route('rfid.scans');
        $host = parse_url($endpoint, PHP_URL_HOST);

        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $addresses = gethostbynamel(gethostname()) ?: [];
            $lanAddresses = array_values(array_filter($addresses, static fn (string $ip): bool =>
                preg_match('/^(?:10\.|192\.168\.|172\.(?:1[6-9]|2\d|3[01])\.)/', $ip) === 1));
            $address = in_array('192.168.137.1', $lanAddresses, true)
                ? '192.168.137.1'
                : (count($lanAddresses) === 1 ? $lanAddresses[0] : null);
            $endpoint = $address
                ? preg_replace('~^(https?://)(?:localhost|127\.0\.0\.1)(?=[:/])~', '${1}'.$address, $endpoint)
                : '';
        }

        return view('settings.rfid-device', ['attendanceEndpoint' => $endpoint]);
    }
}
