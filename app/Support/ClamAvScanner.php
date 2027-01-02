<?php

namespace App\Support;

use RuntimeException;

final class ClamAvScanner
{
    public function scan(string $contents): bool
    {
        $host = config('integrations.clamav.host');
        if (! is_string($host) || $host === '') {
            return true;
        }

        $portConfig = config('integrations.clamav.port', 3310);
        $port = is_int($portConfig) || is_string($portConfig) ? (int) $portConfig : 3310;
        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 3);
        if ($socket === false) {
            throw new RuntimeException("Unable to connect to ClamAV: {$errorMessage} ({$errorCode})");
        }

        fwrite($socket, "zINSTREAM\0");
        $chunks = str_split($contents, 8192);
        foreach ($chunks as $chunk) {
            fwrite($socket, pack('N', strlen($chunk)).$chunk);
        }
        fwrite($socket, pack('N', 0));

        $response = stream_get_contents($socket);
        if (! is_string($response)) {
            fclose($socket);
            throw new RuntimeException('Unable to read the ClamAV response.');
        }
        fclose($socket);

        return str_contains(strtolower($response), 'found') === false;
    }
}
