<?php

class TelegraphText
{
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = __DIR__ . DIRECTORY_SEPARATOR . 'texts' . DIRECTORY_SEPARATOR; // папка для файлов
    private string $title; // заголовок текста
    private string $text; // текст
    private string $author; // имя автора
    private string $published; // дата и время последнего изменения
    private string $slug; // уникальное имя для файла, в котором будет храниться текст

    public function __construct(string $title, string $text, string $author)
    {
        $this->title = $title;
        $this->text = $text;
        $this->author = $author;
        $this->published = self::generateDate();
        $this->slug = self::generateSlug($this->title);
    }

    // Геттеры
    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    // Сеттеры
    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    private static function getFilePath(string $slug): string
    {
        return self::STORAGE_PATH . $slug . '.' . self::EXTENSION;
    }

    private static function generateSlug(string $title): string
    {
        return str_replace(' ', '-', $title);
    }

    private static function generateDate(): string
    {
        return date('Y-m-d H:i:s');
    }

    public function storeText(): string
    {
        $data = [
            'title' => $this->title,
            'text' => $this->text,
            'author' => $this->author,
            'published' => $this->published,
        ];

        $dataStr = serialize($data);

        if (!is_dir(self::STORAGE_PATH)) {
            mkdir(self::STORAGE_PATH);
        }

        $filePath = self::getFilePath($this->slug);

        file_put_contents($filePath, $dataStr);

        return $this->slug;
    }

    public static function loadText(string $slug): ?TelegraphText
    {
        $filePath = self::getFilePath($slug);

        if (!file_exists($filePath)) {
            return null;
        }

        $content = file_get_contents($filePath);

        if (empty($content)) {
            return null;
        }

        $data = unserialize($content);

        $telegraphText = new self($data['title'], $data['text'], $data['author']);
        $telegraphText->published = $data['published'];

        return $telegraphText;
    }

    public function editText(string $title, string $text): void
    {
        $oldFilePath = self::getFilePath($this->slug);

        $this->title = $title;
        $this->text = $text;
        $this->published = self::generateDate();

        // Генерация нового slug
        $this->slug = self::generateSlug($title);

        $newFilePath = self::getFilePath($this->slug);

        // Переименовываем файл, если он существует
        if (file_exists($oldFilePath) && $oldFilePath !== $newFilePath) {
            rename($oldFilePath, $newFilePath);
        }
    }
}

abstract class Storage
{
    /**
     * Создать объект в хранилище.
     *
     * @param TelegraphText $object Объект, который нужно сохранить
     * @return string Уникальный идентификатор сохранённого объекта
     */
    abstract public function create(TelegraphText $object): string;

    /**
     * Получить объект из хранилища.
     *
     * @param string $slug Уникальный slug объекта
     * @return TelegraphText|null Найденный объект
     */
    abstract public function read(string $slug): ?TelegraphText;

    /**
     * Обновить существующий объект в хранилище.
     *
     * @param string $slug Уникальный slug объекта
     * @param TelegraphText $object Обновлённый объект
     * @return bool true, если обновление прошло успешно
     */
    abstract public function update(string $slug, TelegraphText $object): bool;

    /**
     * Удалить объект из хранилища.
     *
     * @param string $slug Уникальный slug объекта
     * @return bool true, если удаление прошло успешно
     */
    abstract public function delete(string $slug): bool;

    /**
     * Получить список всех объектов из хранилища.
     *
     * @return array Массив объектов
     */
    abstract public function list(): array;
}

abstract class User
{
    protected int $id; // Уникальный идентификатор
    protected string $name; // Имя пользователя
    protected string $role; // Роль (автор, администратор)

    /**
     * Выводит список, доступных пользователю для редактирования, текстов
     */
    abstract public function getTextsToEdit();
}

class FileStorage extends Storage
{
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = __DIR__ . DIRECTORY_SEPARATOR . 'objects' . DIRECTORY_SEPARATOR; // папка для файлов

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

        $baseSlug = self::generateSlug($object->getSlug());

        $slug = $baseSlug;

        for ($counter = 1; file_exists(self::getFilePath($slug)); $counter++) {
            $slug = $baseSlug . '_' . $counter;
        }

        $filePath = self::getFilePath($slug);

        $object->setSlug($slug);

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

        $object->setSlug($slug);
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

$objectText = new TelegraphText('title title', 'text', 'Роман');
print_r($objectText);

$fileStorage = new FileStorage();

$slug = $fileStorage->create($objectText);

echo 'Проверка slug: ' . $slug . PHP_EOL;

$objectText = $fileStorage->read($slug);
print_r($fileStorage->read($slug));

$objectText = new TelegraphText('title title title', 'text text text', 'Роман');
$updateObjectText = $fileStorage->update($slug, $objectText);

echo $updateObjectText
    ? 'Обновления прошли успешно' . PHP_EOL
    : 'Что то пошло не так' . PHP_EOL;

$slug = 'title-title_2025-09-22_1';
$deleteObjectText = $fileStorage->delete($slug);

echo $updateObjectText
    ? 'Удаление прошло успешно' . PHP_EOL
    : 'Что то пошло не так' . PHP_EOL;

$allObjects = $fileStorage->list();

foreach ($allObjects as $object) {
    echo $object->getSlug() . PHP_EOL;
}

foreach ($allObjects as $object) {
    echo $object->getTitle() . PHP_EOL;
}

