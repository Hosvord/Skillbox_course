<?php

$searchRoot = __DIR__;

function searchFile(string $searchRoot, string $searchName, array &$searchResult): void
{

    $dirItems = scandir($searchRoot);

    foreach ($dirItems as $itemName) {

        if ($itemName === '.' || $itemName === '..') {
            continue;
        }

        $path = $searchRoot . DIRECTORY_SEPARATOR . $itemName;

        if (is_dir($path)) {
            searchFile($path, $searchName, $searchResult);
        }

        if (is_file($path) && $itemName === $searchName) {
            $searchResult[] = $path;
        }

    }
}

do {
    $searchName = readline('Введите имя файла (или "exit" для выхода): ');
    if ($searchName === 'exit') {
        break;
    }

    $searchResult = [];

    searchFile($searchRoot, $searchName, $searchResult);

    $searchResult = array_filter($searchResult, 'filesize');

    echo empty($searchResult)
        ? "Файл не найден."
        : implode("\n", $searchResult);

    echo PHP_EOL;
} while (true);



