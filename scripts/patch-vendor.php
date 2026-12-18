<?php

/**
 * Applies PHP 8.1+ ArrayAccess compatibility annotations to the legacy cart
 * package after Composer installs it. The package is intentionally ignored by
 * Git, so this makes the production fix repeatable rather than a manual edit
 * inside vendor/.
 */

$file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'mike182uk'
    . DIRECTORY_SEPARATOR . 'cart' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'CartItem.php';

if (!is_file($file)) {
    exit(0);
}

$source = file_get_contents($file);
if ($source === false) {
    fwrite(STDERR, "Unable to read legacy cart package.\n");
    exit(1);
}

$methods = array('offsetExists', 'offsetGet', 'offsetSet', 'offsetUnset');
$changed = false;

foreach ($methods as $method) {
    $needle = 'public function ' . $method . '(';
    $position = strpos($source, $needle);

    if ($position === false) {
        continue;
    }

    $lineStart = strrpos(substr($source, 0, $position), "\n") + 1;
    $precedingSource = substr($source, max(0, $lineStart - 100), $lineStart);
    if (strpos($precedingSource, '#[\\ReturnTypeWillChange]') !== false) {
        continue;
    }

    $indent = substr($source, $lineStart, $position - $lineStart);
    $source = substr_replace($source, $indent . '#[\\ReturnTypeWillChange]' . PHP_EOL, $lineStart, 0);
    $changed = true;
}

if ($changed && file_put_contents($file, $source) === false) {
    fwrite(STDERR, "Unable to update legacy cart package.\n");
    exit(1);
}

if ($changed) {
    echo "Applied PHP 8.5 compatibility patch to mike182uk/cart.\n";
}
