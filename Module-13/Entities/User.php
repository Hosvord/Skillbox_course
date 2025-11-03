<?php

namespace Entities;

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