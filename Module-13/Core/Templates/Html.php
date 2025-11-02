<?php

namespace Core\Templates;

use Entities\View;
use Entities\TelegraphText;
use DateTime;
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