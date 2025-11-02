<?php

namespace Entities;

use InvalidArgumentException;
use DateTime;
use Exception;

class TelegraphText
{
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = BASE_PATH . DIRECTORY_SEPARATOR . 'texts' . DIRECTORY_SEPARATOR; // папка для файлов
    private string $author; // имя автора
    private string $title; // заголовок текста
    private string $text; // текст
    private string $published; // дата и время последнего изменения
    private string $slug; // уникальное имя для файла, в котором будет храниться текст

    public function __construct(string $author, string $title, string $text)
    {
        $this->author = $author;
        $this->title = $title;
        $this->text = $text;
        $this->published = self::generateDate();
        $this->slug = self::generateSlug($this->title);
    }

    //----------------обычные геттеры и сеттеры----------------------

    //----------------------title------------------------
    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    //----------------------text------------------------
    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    //----------------------author------------------------
    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        // Убираем лишние пробелы
        $author = trim($author);

        if (mb_strlen($author) > 120) {
            throw new InvalidArgumentException('Имя автора не должно превышать 120 символов.');
        }

        $this->author = $author;
    }

    //----------------------published------------------------
    public function getPublished(): string
    {
        return $this->published;
    }

    public function setPublished(string $published): void
    {
        try {
            $publishedDate = new DateTime($published);
        } catch (Exception) {
            throw new InvalidArgumentException("Неверный формат даты: " . $published);
        }

        $now = new DateTime();

        // Проверяем: дата публикации должна быть >= текущей
        if ($publishedDate < $now) {
            throw new InvalidArgumentException("Дата публикации не может быть меньше текущей даты и времени.");
        }

        // Преобразуем дату в стандартный формат
        $this->published = $publishedDate->format('Y-m-d H:i:s');
    }

    //----------------------slug------------------------
    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            throw new InvalidArgumentException(
                "Недопустимый формат slug. Разрешены только латинские буквы, цифры, дефис (-) и подчёркивание (_)."
            );
        }
        $this->slug = $slug;
    }

    //----------------------универсальный геттер----------------------
    public function get(string $name): mixed
    {
        // Преобразуем имя поля в имя метода (title -> getTitle)
        $method = 'get' . ucfirst($name);

        if (method_exists($this, $method)) {
            return $this->$method();
        }
        throw new InvalidArgumentException("Свойства $name не существует");

    }

    //----------------------универсальный сеттер----------------------
    public function set(string $name, string $value): void
    {
        $method = 'set' . ucfirst($name);
        if (method_exists($this, $method)) {
            $this->$method($value);
            return;
        }
        throw new InvalidArgumentException("Свойство $name не существует");
    }

    //----------------------магический геттер----------------------
    public function __get(string $name): mixed
    {
        // Обработка text - выгружаем текст из файла
        if ($name === 'text') {
            $obj = $this->loadText($this->slug);
            return $obj?->getText();
        }

        return $this->get($name);
    }

    //----------------------магический сеттер----------------------
    public function __set(string $name, $value): void
    {
        // Обработка text — сохраняем текст в файл
        if ($name === 'text') {
            $this->text = $value;
            $this->storeText();
            return;
        }

        $this->set($name, $value);
    }

    // ---------- Вспомогательные методы ----------
    private static function getFilePath(string $slug): string
    {
        return self::STORAGE_PATH . $slug . '.' . self::EXTENSION;
    }

    private static function generateSlug(string $title): string
    {
        return strtolower(str_replace(' ', '-', trim($title)));
    }

    private static function generateDate(): string
    {
        return date('Y-m-d H:i:s');
    }

    private function storeText(): string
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

    private function loadText(string $slug): ?TelegraphText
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

        $telegraphText = new self($data['author'], $data['title'], $data['text']);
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