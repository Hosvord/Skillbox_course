<?php

namespace Entities;

use Interfaces\IRender;
use RuntimeException;

abstract class View implements IRender
{
    /**
     * Путь до папки с шаблонами.
     *
     * @var string
     */
    private const TEMPLATE_PATH = BASE_PATH . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR;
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
            throw new RuntimeException("Файл шаблона не найден: $filePath");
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