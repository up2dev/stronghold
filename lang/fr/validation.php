<?php

/*
 * The other rules fall back to the English messages of Laravel.
 */

return [
    'array' => 'Le champ :attribute doit être une liste.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'date' => "Le champ :attribute n'est pas une date valide.",
    'different' => 'Les champs :attribute et :other doivent être différents.',
    'distinct' => 'Le champ :attribute contient une valeur en double.',
    'email' => 'Le champ :attribute doit être une adresse email valide.',
    'exists' => "La valeur du champ :attribute n'existe pas.",
    'file' => 'Le champ :attribute doit être un fichier.',
    'in' => "La valeur du champ :attribute n'est pas acceptée.",
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'lte' => [
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
    ],
    'max' => [
        'array' => 'Le champ :attribute contient au maximum :max éléments.',
        'file' => 'Le fichier :attribute pèse au maximum :max Ko.',
        'numeric' => 'Le champ :attribute vaut au maximum :max.',
        'string' => 'Le champ :attribute contient au maximum :max caractères.',
    ],
    'min' => [
        'array' => 'Le champ :attribute contient au minimum :min éléments.',
        'file' => 'Le fichier :attribute pèse au minimum :min Ko.',
        'numeric' => 'Le champ :attribute vaut au minimum :min.',
        'string' => 'Le champ :attribute contient au minimum :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_without' => 'Le champ :attribute est obligatoire sans :values.',
    'same' => 'Les champs :attribute et :other doivent être identiques.',
    'size' => [
        'array' => 'Le champ :attribute doit contenir :size éléments.',
        'file' => 'Le fichier :attribute doit peser :size Ko.',
        'numeric' => 'Le champ :attribute doit valoir :size.',
        'string' => 'Le champ :attribute doit contenir :size caractères.',
    ],
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette valeur du champ :attribute est déjà utilisée.',

    'attributes' => [
        'email' => 'email',
        'login' => 'identifiant',
        'name' => 'nom',
        'password' => 'mot de passe',
        'new_password' => 'nouveau mot de passe',
        'surname' => 'prénom',
        'roles' => 'rôles',
        'permissions' => 'permissions',
    ],
];
