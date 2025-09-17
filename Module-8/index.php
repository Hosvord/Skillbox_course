<?php

class TelegraphText
{
    private string $title; // заголовок текста
    private string $text; // текст
    private string $author; // имя автора
    private string $published; // дата и время последнего изменения
    private string $slug; // уникальное имя для файла, в котором будет храниться текст
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = __DIR__ . DIRECTORY_SEPARATOR . 'texts' . DIRECTORY_SEPARATOR; // папка для файлов


    public function __construct(string $title, string $text, string $author)
    {
        $this->title = $title;
        $this->text = $text;
        $this->author = $author;
        $this->published = self::generateDate();
        $this->slug = self::generateSlug($this->title);
    }

    // Геттеры для приватных полей
    public function getTitle(): string
    {
        return $this->title;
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

$text = new TelegraphText('hello world', 'text text text', 'Roman');
print_r($text);

$text->editText('hello word word', 'text text text text');
print_r($text);

$textSlug = $text->storeText();
echo $textSlug . PHP_EOL;

$text = TelegraphText::loadText($textSlug);
echo $text->getTitle() . PHP_EOL;

$text->editText('word hello', 'text1 text1 text1 text1');
print_r($text);

$textSlug = $text->storeText();
echo $textSlug . PHP_EOL;

$text = TelegraphText::loadText($textSlug);
echo $text->getTitle() . PHP_EOL;
