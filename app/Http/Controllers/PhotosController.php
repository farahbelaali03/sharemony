<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Support\Facades\Storage;

class PhotosController extends Controller
{
    // EF-06 : les photos sont dans storage/app/private, on les envoie par ici
    public function afficher(Photo $photo)
    {
        abort_unless(Storage::exists($photo->chemin), 404);

        // sécurité : on efface un texte déjà écrit avant l'image (ex. une ligne vide avant <?php)
        if (ob_get_length()) {
            ob_clean();
        }

        return Storage::response($photo->chemin);
    }
}
