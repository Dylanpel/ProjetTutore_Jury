<?php

namespace App\Service;

use App\Calcul\CalculateurAnnee;
use App\Calcul\CalculateurDivision;
use App\Calcul\CalculateurGroupe;
use App\Calcul\CalculateurUe;
use App\Entity\Etudiant;

class ReleveNotes
{
    public function __construct(
        private readonly CalculateurUe $calculateurUe,
        private readonly CalculateurGroupe $calculateurGroupe,
        private readonly CalculateurDivision $calculateurDivision,
        private readonly CalculateurAnnee $calculateurAnnee,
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

        $resultatDivision = [];
        foreach($etudiant->getNoteDivisions() as $noteDivision) {
            $resultat = $this->calculateurDivision->calculerDivision($noteDivision);

            $resultatDivision[] = [
                'nom' => $noteDivision->getDivision()->getNom(),
                'moyenne' => $resultat->moyenne,
                'estComplet' => $resultat->estComplet,
                'estValide' => $resultat->estValide,
                'moyenneValidation' => $noteDivision->getDivision()->getMoyenneValidation(),
            ];
        }

        $resultatAnnee = [];
        foreach($etudiant->getNoteAnnees() as $noteAnnee) {
            $resultat = $this->calculateurAnnee->calculerAnnee($noteAnnee);

            $resultatAnnee[] = [
                'nom' => $noteAnnee->getAnnee()->getNom(),
                'moyenne' => $resultat->moyenne,
                'estComplet' => $resultat->estComplet,
                'estValide' => $resultat->estValide,
                'moyenneValidation' => $noteAnnee->getAnnee()->getMoyenneValidation(),
            ];
        }

        return [
            'resultatUe' => $resultatUe,
            'resultatGroupe' => $resultatGroupe,
            'resultatDivision' => $resultatDivision,
            'resultatAnnee' => $resultatAnnee,
        ];
    }
}