<?php

namespace Core\Templates;

use Entities\View;
use Entities\TelegraphText;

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