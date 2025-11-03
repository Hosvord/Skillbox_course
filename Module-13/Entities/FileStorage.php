<?php

namespace Entities;

class FileStorage extends Storage
{
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = BASE_PATH . DIRECTORY_SEPARATOR . 'objects' . DIRECTORY_SEPARATOR; // папка для файлов

    private static function getFilePath(string $slug): string
    {
        return self::STORAGE_PATH . $slug . '.' . self::EXTENSION;
    }

    private static function generateSlug(string $slug): string
    {
        return $slug . '_' . date('Y-m-d');
    }

    public function create(TelegraphText $object): string
    {
        if (!is_dir(self::STORAGE_PATH)) {
            mkdir(self::STORAGE_PATH);
        }

        $baseSlug = self::generateSlug($object->slug);

        $slug = $baseSlug;

        for ($counter = 1; file_exists(self::getFilePath($slug)); $counter++) {
            $slug = $baseSlug . '_' . $counter;
        }

        $filePath = self::getFilePath($slug);

        $object->slug = $slug;

        file_put_contents($filePath, serialize($object));

        return $slug;
    }

    public function read(string $slug): ?TelegraphText
    {
        $filePath = self::getFilePath($slug);

        if (!file_exists($filePath)) {
            return null;
        }

        $data = file_get_contents($filePath);

        if (empty($data)) {
            return null;
        }

        $object = unserialize($data);

        if (!($object instanceof TelegraphText)) {
            return null;
        }

        return $object;
    }

    public function update(string $slug, TelegraphText $object): bool
    {
        $filePath = self::getFilePath($slug);

        if (!file_exists($filePath)) {
            return false;
        }

        $object->slug = $slug;
        $result = file_put_contents($filePath, serialize($object));

        return $result !== false;
    }

    public function delete(string $slug): bool
    {
        $filePath = self::getFilePath($slug);

        if (!file_exists($filePath)) {
            return false;
        }

        return unlink($filePath);
    }

    public function list(): array
    {
        $objects = [];

        if (!is_dir(self::STORAGE_PATH)) {
            return $objects;
        }

        // Получаем список всех файлов в директории
        $files = scandir(self::STORAGE_PATH);

        foreach ($files as $file) {
            // Пропускаем "." и ".."
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = self::STORAGE_PATH . $file;

            if (!is_file($filePath)) {
                continue;
            }

            $content = file_get_contents($filePath);
            if (!empty($content)) {
                $object = unserialize($content);

                if ($object instanceof TelegraphText) {
                    $objects[] = $object;
                }
            }
        }

        return $objects;
    }
}