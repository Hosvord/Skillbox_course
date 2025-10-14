<?php

class TelegraphText
{
    private const EXTENSION = 'txt'; // формат файла
    private const STORAGE_PATH = __DIR__ . DIRECTORY_SEPARATOR . 'texts' . DIRECTORY_SEPARATOR; // папка для файлов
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
    private function getTitle(): string
    {
        return $this->title;
    }

    private function setTitle(string $title): void
    {
        $this->title = $title;
    }

    //----------------------text------------------------
    private function getText(): string
    {
        return $this->text;
    }

    private function setText(string $text): void
    {
        $this->text = $text;
    }

    //----------------------author------------------------
    private function getAuthor(): string
    {
        return $this->author;
    }

    private function setAuthor(string $author): void
    {
        // Убираем лишние пробелы
        $author = trim($author);

        if (mb_strlen($author) > 120) {
            throw new InvalidArgumentException('Имя автора не должно превышать 120 символов.');
        }

        $this->author = $author;
    }

    //----------------------published------------------------
    private function getPublished(): string
    {
        return $this->published;
    }

    private function setPublished(string $published): void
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
    private function getSlug(): string
    {
        return $this->slug;
    }

    private function setSlug(string $slug): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            throw new InvalidArgumentException(
                "Недопустимый формат slug. Разрешены только латинские буквы, цифры, дефис (-) и подчёркивание (_)."
            );
        }
        $this->slug = $slug;
    }

    //----------------------универсальный геттер----------------------
    private function get(string $name): mixed
    {
        // Преобразуем имя поля в имя метода (title -> getTitle)
        $method = 'get' . ucfirst($name);

        if (method_exists($this, $method)) {
            return $this->$method();
        }
        throw new InvalidArgumentException("Свойства $name не существует");

    }

    //----------------------универсальный сеттер----------------------
    private function set(string $name, string $value): void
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

interface IRender
{
    /**
     * Отобразить объект в строковом виде (например, HTML).
     *
     * @param TelegraphText $telegraphText Объект для отображения
     * @return string Результат рендеринга
     */
    public function render(TelegraphText $telegraphText): string;
}

abstract class View implements IRender
{
    /**
     * Путь до папки с шаблонами.
     *
     * @var string
     */
    private const TEMPLATE_PATH = __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR;
    /**
     * Имя шаблона.
     *
     * @var string
     */
    protected string $templateName;

    /**
     * Массив переменных для шаблона.
     *
     * @var array
     */
    protected array $variables = [];

    /**
     * Конструктор.
     *
     * @param string $templateName Имя шаблона
     */
    public function __construct(string $templateName)
    {
        $this->templateName = $templateName;
    }

    /**
     * Добавить переменные в шаблон.
     *
     * @param array $variables Ассоциативный массив переменных
     * @return void
     */
    public function addVariablesToTemplate(array $variables): void
    {
        $this->variables = $variables;
    }

    /**
     * Загружает шаблон по имени и расширению.
     *
     * Формирует путь к файлу шаблона в директории `templates`,
     * проверяет его существование и возвращает содержимое.
     *
     * @param string $extension Расширение файла шаблона (например: swig, spl)
     * @return string Содержимое файла шаблона
     *
     * @throws RuntimeException Если файл шаблона не найден
     */
    protected function loadTemplate(string $extension): string
    {
        $filePath = sprintf(self::TEMPLATE_PATH . "%s.%s", $this->templateName, $extension);

        if (!file_exists($filePath)) {
            throw new \RuntimeException("Файл шаблона не найден: $filePath");
        }

        return file_get_contents($filePath);
    }

    /**
     * Извлекает значения полей из объекта TelegraphText.
     *
     * Проходит по массиву $this->variables и получает для каждого
     * указанного свойства значение из объекта TelegraphText с помощью метода get().
     *
     * @param TelegraphText $telegraphText Объект, из которого извлекаются данные
     * @return array Ассоциативный массив вида ['имя_поля' => 'значение']
     */
    protected function extractFieldValue(TelegraphText $telegraphText): array
    {
        $data = [];
        foreach ($this->variables as $var) {
            $data[$var] = $telegraphText->$var;
        }
        return $data;
    }
}

class Swig extends View
{
    public function render(TelegraphText $telegraphText): string
    {
        $template = $this->loadTemplate("swig");
        $data = $this->extractFieldValue($telegraphText);

        foreach ($data as $key => $value) {
            $template = str_replace("{{ " . $key . " }}", $value, $template);
        }

        return $template;
    }
}

class Spl extends View
{
    public function render(TelegraphText $telegraphText): string
    {
        $template = $this->loadTemplate("spl");
        $data = $this->extractFieldValue($telegraphText);

        foreach ($data as $key => $value) {
            $template = str_replace("$$" . $key . "$$", $value, $template);
        }

        return $template;
    }
}

class Html extends View
{
    public function render(TelegraphText $telegraphText): string
    {
        $template = $this->loadTemplate("html");
        $data = $this->extractFieldValue($telegraphText);

        foreach ($data as $key => $value) {
            if ($key === 'published') {
                $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value);
                $value = $dt->format('d.m.Y'); // меняем формат
            }
            $template = str_replace("[[ " . $key . " ]]", htmlspecialchars($value, ENT_QUOTES), $template);
        }

        return $template;
    }
}


