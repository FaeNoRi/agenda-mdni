<?php

namespace App\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Version du site en ligne, sans rien à saisir : une empreinte des fichiers du code (date de modification la plus
 * récente + nombre de fichiers). Un envoi FTP change ces dates, donc la version. Sert à l'encart « Site mis à jour »
 * des pages restées ouvertes sur une version antérieure.
 */
class VersionSite
{
    /** Dossiers qui composent le site (relatifs à la racine du projet). */
    public const DOSSIERS = ['app', 'config', 'routes', 'resources/views', 'public/assets', 'public/build'];

    private static ?string $memo = null;

    public static function actuelle(): string
    {
        return self::$memo ??= self::calculer(array_map(fn ($d) => base_path($d), self::DOSSIERS));
    }

    /** Empreinte de plusieurs dossiers (ceux qui n'existent pas sont ignorés). */
    public static function calculer(array $dossiers): string
    {
        $plusRecent = 0;
        $nombre = 0;

        foreach ($dossiers as $dossier) {
            if (!is_dir($dossier)) {
                continue;
            }

            $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS));
            foreach ($fichiers as $fichier) {
                if ($fichier->isFile()) {
                    $nombre++;
                    $plusRecent = max($plusRecent, $fichier->getMTime());
                }
            }
        }

        return substr(md5($plusRecent . '-' . $nombre), 0, 12);
    }

    /** Pour les tests : oublie la version calculée pendant la requête. */
    public static function oublier(): void
    {
        self::$memo = null;
    }
}
