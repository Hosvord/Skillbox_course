<?php

namespace Interfaces;

use Entities\TelegraphText;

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