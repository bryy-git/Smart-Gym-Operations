<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RfidEnrollmentService
{
    private const PENDING = 'rfid.enrollment.pending';

    private const LOCK = 'rfid.enrollment.lock';

    private const SCAN_SECONDS = 25;

    private const RESULT_SECONDS = 60;

    public function start(string $owner): ?string
    {
        return Cache::lock(self::LOCK, 5)->block(2, function () use ($owner): ?string {
            if (Cache::has(self::PENDING)) {
                return null;
            }

            $id = (string) Str::uuid();
            Cache::put($this->key($id), ['owner' => $owner, 'uid' => null], self::RESULT_SECONDS);
            Cache::put(self::PENDING, $id, self::SCAN_SECONDS);

            return $id;
        });
    }

    public function result(string $id, string $owner): ?array
    {
        $scan = Cache::get($this->key($id));
        if (($scan['owner'] ?? null) !== $owner) {
            return null;
        }

        if ($scan['uid'] !== null) {
            return ['status' => 'captured', 'uid' => $scan['uid']];
        }

        if (Cache::get(self::PENDING) === $id) {
            return ['status' => 'waiting'];
        }

        // Capture may have completed between the two cache reads.
        $uid = Cache::get($this->key($id))['uid'] ?? null;

        return $uid === null ? ['status' => 'expired'] : ['status' => 'captured', 'uid' => $uid];
    }

    public function cancel(string $id, string $owner): void
    {
        Cache::lock(self::LOCK, 5)->block(2, function () use ($id, $owner): void {
            $scan = Cache::get($this->key($id));
            if (($scan['owner'] ?? null) !== $owner) {
                return;
            }

            if (Cache::get(self::PENDING) === $id && $scan['uid'] === null) {
                Cache::forget(self::PENDING);
                Cache::forget($this->key($id));
            }
        });
    }

    public function capture(string $uid): bool
    {
        $id = Cache::get(self::PENDING);
        if ($id === null) {
            return false;
        }

        return Cache::lock(self::LOCK, 5)->block(2, function () use ($id, $uid): bool {
            if (Cache::get(self::PENDING) !== $id) {
                return false;
            }

            $key = $this->key($id);
            $scan = Cache::get($key);
            if ($scan === null || $scan['uid'] !== null) {
                return false;
            }

            $scan['uid'] = $uid;
            Cache::put($key, $scan, self::RESULT_SECONDS);
            Cache::forget(self::PENDING);

            return true;
        });
    }

    private function key(string $id): string
    {
        return 'rfid.enrollment.scan.'.$id;
    }
}
