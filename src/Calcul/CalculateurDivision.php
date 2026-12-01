<?php

namespace App\Calcul;

use App\Entity\NoteDivision;
use App\Repository\NoteGroupeRepository;

class CalculateurDivision
{
    public function __construct(
        private readonly CalculateurGroupe $calculateurGroupe,
        private readonly NoteGroupeRepository $noteGroupeRepository,
    )
    {
    }

    /**
     * Calcule la moyenne d'une division pour un étudiant
     * 
     * Une note saisie directement sur la division prime sur le calcul.
     * Sinon, la moyenne est celle du groupe racine de la division.
     * Si la note du groupe est absente ou incomplète, aucune moyenne n'est produite.
     * Les points du jury sont ajoutés à la moyenne, puis celle-ci est comparée 
     * à la moyenne de validation de la division (10 par defaut).
     */
    public function calculerDivision(NoteDivision $noteDivision): ResultatDto
    {
         // Une note saisie directement prime sur le calcul
        if($noteDivision->getNote() !== null) {
            $moyenne = $noteDivision->getNote();
        } else {
            $etudiant = $noteDivision->getEtudiant();
            $groupe = $noteDivision->getDivision()->getGroupe();

            // La note du groupe racine de la division pour cet étudiant
            $noteGroupe = $this->noteGroupeRepository->findOneBy(['etudiant'=>$etudiant,'groupe'=>$groupe]);

            if($noteGroupe === null) {
                return new ResultatDto(null, false);
            }

            $resultatGroupe = $this->calculateurGroupe->calculerGroupe($noteGroupe);

            if(!$resultatGroupe->estComplet) {
                return new ResultatDto(null, false);
            }

            $moyenne = $resultatGroupe->moyenne;
        }

        // Ajout des points du jury de la division
        $moyenne = $this->appliquerPoints($moyenne, $noteDivision->getPointsJury());

         // La division est validée si la moyenne atteint le seuil (10 par défaut)
        $seuil = $noteDivision->getDivision()->getMoyenneValidation() ?? 10.0;
        $estValide = $moyenne >= $seuil;

        return new ResultatDto($moyenne, true, $estValide);
    }

     /**
    * Rajoute les points du jury à la note
    */
    private function appliquerPoints(float $note, ?float $pointsJury): float
    {
        return $note + ($pointsJury ?? 0.0);
    }
}