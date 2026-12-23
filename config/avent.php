<?php

/*
 | Calendrier de l'avent du Floppy Bord (page /avent, bouton « Avent » du menu flottant).
 |
 | - Les cases s'ouvrent du 1er au 24 décembre ; la page reste visible jusqu'au 9 janvier
 |   (Saison::AVENT_FIN_JANVIER), toutes les cases restant ouvrables.
 | - Le contenu d'une case n'est envoyé au navigateur qu'à son ouverture, et jamais avant son jour.
 | - categorie : « Raccourci », « Le saviez-vous ? », « Astuce » ou « Bilan » (case 24, chiffres de l'année).
 | - touches (facultatif) : les touches du raccourci, affichées comme sur un clavier.
 |
 | Pour modifier un texte : éditer ce fichier et l'envoyer en FTP (aucune base de données à toucher).
 */

return [
    // Date simulée pour tester en local (ex. AVENT_AUJOURDHUI=2026-12-24). Ignorée hors environnement « local ».
    'aujourdhui' => env('AVENT_AUJOURDHUI'),

    // Mot de fin d'année affiché sous le bilan (case 24). null = pas d'encadré.
    'message' => "Salut l'équipe, j'espère que suivre ce petit calendrier tout au long du mois vous aura plu.\n"
        . "Personnellement, cette année 2026 m'a apporté plein de nouvelles idées, et j'espère que 2027 sera encore meilleure.\n"
        . "Je vous souhaite à tous de passer de bonnes et chaleureuses fêtes de fin d'année !",
    'signature' => 'Clément 🎄❤️❄️',

    // Tuile « Évolution des outils Floppy » (Floppy Bord, Floppy Là et Flo'Pilot) : le serveur n'a pas l'historique Git, le nombre
    // est donc relevé à la main (commits du dépôt). Affichée seulement pour cette année-là.
    'nouveautes' => ['annee' => 2026, 'nombre' => 125],

    // Seul compte (users.id) qui peut voir la case 24 avant l'heure, sur /avent/apercu-24. null = personne.
    'apercu_user_id' => 1,

    // Tuile « Habitué de l'année » : un adhérent extérieur au fonctionnement de l'association. Tout s'écrit en minuscules,
    // sans accent. Les membres de l'équipe (nom, prénom ou initiales) sont déjà exclus automatiquement.
    // - structures_internes : exclues dès que le mot apparaît (« EDL + MDNI », « EDL - Charles »…) ;
    // - commanditaires_exclus : exclus si c'est le nom complet.
    'structures_internes' => ['mdni', 'edl'],
    'commanditaires_exclus' => ['equipe', 'exceptionnel', 'fun', 'technique', 'technique ia', 'interne', 'fablab', 'divers', 'non', 'test'],

    'cases' => [
        1 => ['categorie' => 'Raccourci', 'titre' => 'Win + V : le presse-papier à mémoire', 'touches' => ['Win', 'V'],
            'texte' => "Tu as copié trois choses d'affilée ? Win + V les retrouve toutes. La première fois, Windows propose d'activer l'historique : dis oui !"],
        2 => ['categorie' => 'Astuce', 'titre' => 'Le survol qui sauve',
            'texte' => "Avant de cliquer sur un lien dans un mail, passe la souris dessus sans cliquer : la vraie adresse s'affiche en bas de l'écran. Si elle ne ressemble pas à l'expéditeur, méfiance."],
        3 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Le tout premier SMS',
            'texte' => "Le 3 décembre 1992, un ingénieur a envoyé le premier SMS de l'histoire, depuis un ordinateur vers un téléphone. Son contenu : « Merry Christmas »."],
        4 => ['categorie' => 'Le saviez-vous ?', 'titre' => "D'où vient le mot « spam » ?",
            'texte' => "D'un sketch des Monty Python (1970) : dans un café, tous les plats contiennent du Spam, un jambon en boîte, et des clients le chantent en boucle jusqu'à couvrir la conversation. Comme les pubs dans nos boîtes mail !"],
        5 => ['categorie' => 'Raccourci', 'titre' => 'Win + Maj + S : la capture express', 'touches' => ['Win', 'Maj', 'S'],
            'texte' => "Sélectionne une zone de l'écran, elle part directement dans le presse-papier. Parfait pour les supports d'atelier."],
        6 => ['categorie' => 'Astuce', 'titre' => 'Ctrl + molette : on y voit mieux', 'touches' => ['Ctrl', 'Molette'],
            'texte' => "Texte trop petit ? Maintiens Ctrl et tourne la molette de la souris pour zoomer sur la page. Ctrl + 0 remet la taille normale. Très utile en atelier."],
        7 => ['categorie' => 'Le saviez-vous ?', 'titre' => '1,44 Mo, pas un de plus',
            'texte' => "Une disquette 3,5 pouces contient 1,44 Mo. Il en faudrait environ trois pour stocker une seule photo de smartphone."],
        8 => ['categorie' => 'Astuce', 'titre' => 'La phrase de passe',
            'texte' => "Trois ou quatre mots tirés au hasard (« sapin-vélo-moutarde-42 ») : plus solide qu'un mot de passe tordu, et bien plus facile à retenir."],
        9 => ['categorie' => 'Raccourci', 'titre' => 'Win + . : les emojis en un éclair', 'touches' => ['Win', '.'],
            'texte' => "Dans n'importe quel champ de texte, Win + point ouvre le panneau des emojis, symboles et GIF. Idéal pour souhaiter de bonnes fêtes !"],
        10 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Le premier « bug »',
            'texte' => "En 1947, un vrai papillon de nuit coincé dans un relais du calculateur Harvard Mark II a bloqué la machine. Il a été scotché dans le cahier de bord."],
        11 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'La première souris était en bois',
            'texte' => "Le tout premier prototype de souris, conçu dans les années 1960 par Douglas Engelbart, était un petit boîtier en bois monté sur deux roulettes."],
        12 => ['categorie' => 'Raccourci', 'titre' => "Ctrl + Maj + T : l'onglet ressuscité", 'touches' => ['Ctrl', 'Maj', 'T'],
            'texte' => "Onglet fermé par erreur ? Ce raccourci le rouvre, et on peut le répéter pour remonter le temps."],
        13 => ['categorie' => 'Le saviez-vous ?', 'titre' => "L'histoire de l'arobase",
            'texte' => "En 1971, Ray Tomlinson choisit le signe @ pour séparer le nom de la personne et celui de la machine dans le tout premier e-mail entre deux ordinateurs."],
        14 => ['categorie' => 'Raccourci', 'titre' => 'Win + flèche : deux fenêtres côte à côte', 'touches' => ['Win', '←', '→'],
            'texte' => "Win + flèche gauche colle la fenêtre sur la moitié gauche de l'écran, Win + flèche droite sur la droite. Pratique pour comparer deux documents."],
        15 => ['categorie' => 'Astuce', 'titre' => 'Ctrl + F, partout', 'touches' => ['Ctrl', 'F'],
            'texte' => "Une page web, un PDF, un mail, un tableur : Ctrl + F retrouve un mot en une seconde. À montrer à chaque atelier !"],
        16 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Le secret du bouton marche',
            'texte' => "Le symbole du bouton d'alimentation mélange un 1 (allumé) et un 0 (éteint) : le trait vertical dans le cercle, c'est du binaire !"],
        17 => ['categorie' => 'Raccourci', 'titre' => 'Win + L : je verrouille, je file', 'touches' => ['Win', 'L'],
            'texte' => "Tu t'éloignes de ton poste ? Win + L le verrouille. Bon réflexe pour les données des adhérents."],
        18 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Le premier site web',
            'texte' => "Mis en ligne en 1991 au CERN, le tout premier site web est toujours consultable à son adresse d'origine : info.cern.ch."],
        19 => ['categorie' => 'Astuce', 'titre' => 'Les sous-titres en direct', 'touches' => ['Win', 'Ctrl', 'L'],
            'texte' => "Sous Windows 11, ce raccourci affiche des sous-titres automatiques pour tout ce qui sort des haut-parleurs : vidéo, visio… Précieux pour les personnes malentendantes."],
        20 => ['categorie' => 'Astuce', 'titre' => 'La double authentification',
            'texte' => "Un code reçu par SMS ou par une appli en plus du mot de passe : c'est une deuxième serrure sur la porte. À activer sur sa messagerie en priorité."],
        21 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Le QR code et les voitures',
            'texte' => "Le QR code a été inventé en 1994 au Japon… pour suivre des pièces détachées dans les usines automobiles."],
        22 => ['categorie' => 'Raccourci', 'titre' => 'Win + D : retour au bureau', 'touches' => ['Win', 'D'],
            'texte' => "Toutes les fenêtres disparaissent d'un coup, le bureau apparaît. Un deuxième Win + D et tout revient."],
        23 => ['categorie' => 'Le saviez-vous ?', 'titre' => 'Les petits reliefs du F et du J',
            'texte' => "Les touches F et J du clavier portent un petit relief : il permet de poser les index au bon endroit sans regarder. Vérifie, ils y sont !"],
        24 => ['categorie' => 'Bilan', 'titre' => 'Ton année sur le Floppy Bord', 'texte' => null],
    ],
];
