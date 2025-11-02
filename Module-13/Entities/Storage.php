<?php

namespace Entities;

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