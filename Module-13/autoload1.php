<?php

spl_autoload_register(function ($class) {

    // Список директорий, где ищем классы
    $dirs = [
        __DIR__ . '/Entities',
        __DIR__ . '/Interfaces'
    ];

    foreach ($dirs as $dir) {

        // Имя файла совпадает с именем класса
        $file = $dir . '/' . basename($class) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});