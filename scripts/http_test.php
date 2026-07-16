<?php
$opts = ['http' => ['timeout' => 5]];
$context = stream_context_create($opts);
$contents = @file_get_contents('http://127.0.0.1:8000/', false, $context);
if ($contents === false) {
    echo "ERR\n";
    exit(1);
}
echo "OK\n";
echo substr($contents,0,512) . "\n";
