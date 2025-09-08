<?php

$textStorage = [];

function add(string $title, string $text, array &$textStorage): void
{
    $textStorage[] = ['title' => $title, 'text' => $text];
}

add('title1', 'text1', $textStorage);
add('title2', 'text2', $textStorage);
var_dump($textStorage);

function remove(int $index, array &$textStorage): bool
{
    if (array_key_exists($index, $textStorage)) {
        unset($textStorage[$index]);
        return true;
    }
    return false;
}

var_dump(remove(0, $textStorage));
var_dump(remove(5, $textStorage));
var_dump($textStorage);

function edit(int $index, string $title, string $text, array &$textStorage): bool
{
    if (array_key_exists($index, $textStorage)) {
        if ($title !== '') {
            $textStorage[$index]['title'] = $title;
        }
        if ($text !== '') {
            $textStorage[$index]['text'] = $text;
        }
        return true;
    }
    return false;
}

var_dump(edit(1, 'title222222', '', $textStorage));

var_dump($textStorage);

var_dump(edit(0, '', 'title222222', $textStorage));