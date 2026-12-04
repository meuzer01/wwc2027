<?php
// Routeur pour le serveur PHP intégré (développement local uniquement) :
// sert les fichiers statiques existants, envoie tout le reste à Symfony.
$fichier = __DIR__.'/../public'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_URI'] !== '/' && is_file($fichier)) {
    return false;
}
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
require __DIR__.'/../public/index.php';
