<?php
declare(strict_types=1);

function generateId(): string
{
    return strtoupper(substr(bin2hex(random_bytes(7)), 0, 13));
}

/** Append-only local high water mark. All local writers share this directory. */
function reserveLegacyId(string $table, int $floor, string $directory): int
{
    if (!in_array($table, ['red_devices','red_alerts','red_detections','red_alert_deliveries','citizen_reports','sigra_alert_decisions'], true)
        || $floor < 0 || !is_dir($directory)) {
        throw new InvalidArgumentException('Invalid legacy reservation');
    }
    $file = fopen($directory . '/' . $table . '.seq', 'a+b');
    if (!$file) throw new RuntimeException('Sequence unavailable');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Lock failed');
        $size = fstat($file)['size'];
        $last = 0;
        if ($size) {
            if ($size % 17 || fseek($file, -17, SEEK_END) !== 0) throw new RuntimeException('Incomplete reservation');
            $line = fread($file, 17);
            if (!preg_match('/^[0-9]{16}\n$/D', $line)) throw new RuntimeException('Damaged sequence');
            $last = (int)$line;
        }
        $max = max($last, $floor);
        if ($max >= 9007199254740991) throw new OverflowException('Unsafe JSON number');
        $next = $max + 1;
        if (fwrite($file, sprintf("%016d\n", $next)) !== 17 || !fflush($file) || !fsync($file)) {
            throw new RuntimeException('Reservation not durable');
        }
        return $next;
    } finally {
        fclose($file);
    }
}

function insertWithGeneratedId(callable $insert): string
{
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $id = generateId();
        try {
            $insert($id);
            return $id;
        } catch (Throwable $e) {
            if ($attempt === 3 || (int)$e->getCode() !== 1062 ||
                !preg_match("~for key ['`](?:[a-z0-9_]+\\.)?PRIMARY['`]~i", $e->getMessage())) {
                throw $e;
            }
        }
    }
    throw new LogicException('Unreachable');
}
