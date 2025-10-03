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

    public function __construct(string $author, string $title, string $text)
    {
        $this->title = $title;
        $this->text = $text;
        $this->author = $author;
        $this->published = self::generateDate();
        $this->slug = self::generateSlug($this->title);
    }

    // универсальный геттер
    public function get(string $property): mixed
    {
        if (property_exists($this, $property)) {
            return $this->$property;
        }

        throw new InvalidArgumentException("Свойства $property не существует");
    }

    // универсальный сеттер
    public function set(string $property, mixed $value): void
    {
        if (property_exists($this, $property)) {
            $this->$property = $value;
            return;
        }

        throw new InvalidArgumentException("Свойства $property не существует");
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

        $baseSlug = self::generateSlug($object->get('slug'));

        $slug = $baseSlug;

        for ($counter = 1; file_exists(self::getFilePath($slug)); $counter++) {
            $slug = $baseSlug . '_' . $counter;
        }

        $filePath = self::getFilePath($slug);

        $object->set('slug', $slug);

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

        $object->set('slug', $slug);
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
     * @throws \RuntimeException Если файл шаблона не найден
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
            $data[$var] = $telegraphText->get($var);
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


$telegraphText = new TelegraphText('Vasya', 'some title', 'some text');
$telegraphText->editText('some title title', 'some text text');

$swig = new Swig('telegraph_text');
$swig->addVariablesToTemplate(['slug', 'text']);

$spl = new Spl('telegraph_text');
$spl->addVariablesToTemplate(['slug', 'title', 'text']);

$html = new Html('telegraph_text');
$html->addVariablesToTemplate(['title', 'text', 'author', 'published']);

$templateEngines = [$swig, $spl, $html];
foreach ($templateEngines as $engine) {
    if ($engine instanceof IRender) {
        echo $engine->render($telegraphText) . PHP_EOL;
    } else {
        echo 'Template engine does not support render interface' . PHP_EOL;
    }
}
