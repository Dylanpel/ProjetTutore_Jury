<?php

namespace App\Service;

use App\Calcul\CalculateurGroupe;
use App\Calcul\CalculateurUe;
use App\Entity\Etudiant;

class ReleveNotes
{
    public function __construct(
        private readonly CalculateurUe $calculateurUe,
        private readonly CalculateurGroupe $calculateurGroupe
    )
    {
    }

    public function construireReleve(Etudiant $etudiant): array
    {
        $resultatUe = [];
        foreach($etudiant->getNoteUes() as $noteUe) {
            $resultat = $this->calculateurUe->calculerUe($noteUe);

            $resultatUe[] = [
                'nom' => $noteUe->getUe()->getNom(),
                'ects' => $noteUe->getUe()->getEcts(),
                'moyenne' => $resultat->moyenne,
                'estComplet' => $resultat->estComplet
            ];
        }

        $resultatGroupe = [];
        foreach($etudiant->getNoteGroupes() as $noteGroupe) {
            $resultat = $this->calculateurGroupe->calculerGroupe($noteGroupe);

            $resultatGroupe[] = [
                'nom' => $noteGroupe->getGroupe()->getNom(),
                'type' => $noteGroupe->getGroupe()->getType(),
                'ects' => $noteGroupe->getGroupe()->getEcts(),
                'parent' => $noteGroupe->getGroupe()->getParent()?->getNom(),
                'moyenne' => $resultat->moyenne,
                'estComplet' => $resultat->estComplet
            ];
        }

        return [
            'resultatUe' => $resultatUe,
            'resultatGroupe' => $resultatGroupe
        ];
    }
}