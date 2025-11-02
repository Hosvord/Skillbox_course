<?php

define('BASE_PATH', __DIR__);

require_once 'autoload1.php';

//для autoload1.php
require_once 'Core/Templates/Html.php';


use Core\Templates\Html;
use Entities\TelegraphText;



$telegraphText = new TelegraphText('Alex','title','text');

$html = new Html('telegraph_text');

$html->addVariablesToTemplate(['title', 'text', 'author', 'published']);

echo $html->render($telegraphText);

