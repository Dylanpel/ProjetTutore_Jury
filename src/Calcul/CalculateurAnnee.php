<?php

namespace App\Calcul;

use App\Entity\NoteAnnee;
use App\Repository\NoteDivisionRepository;

class CalculateurAnnee
{
    public function __construct(
        private readonly CalculateurDivision $calculateurDivision,
        private readonly NoteDivisionRepository $noteDivisionRepository,
    )
    {
    }

    /**
     * Calcule la moyenne d'une année pour un étudiant.
     *
     * Une note saisie directement sur l'année prime sur le calcul.
     * Sinon, la moyenne est la moyenne simple des divisions de l'année.
     * Une division dispensée est exclue du calcul. Si une note de division
     * est absente ou incomplète, aucune moyenne n'est produite.
     * Les points du jury et le bonus sont ajoutés à la moyenne, puis celle-ci
     * est comparée à la moyenne de validation de l'année (10 par défaut).
     * Si l'année n'est pas compensable, toutes les divisions doivent
     * en plus être validées.
     */
    public function calculerAnnee(NoteAnnee $noteAnnee): ResultatDto
    {
        // Sert à la validation d'une année non compensable
        $toutesDivisionsValides = true;

        // Une note saisie directement prime sur le calcul
        if($noteAnnee->getNote() !== null) {
            $moyenne = $noteAnnee->getNote();
        } else {
            $somme = 0.0;
            $compteur = 0;
            $etudiant = $noteAnnee->getEtudiant();

            // Moyenne simple des divisions de l'année suivies par l'étudiant
            foreach($noteAnnee->getAnnee()->getDivisions() as $division) {
                $noteDivision = $this->noteDivisionRepository->findOneBy(['etudiant'=>$etudiant,'division'=>$division]);

                if($noteDivision === null) {
                    return new ResultatDto(null, false);
                }

                // Une division dispensée sort du calcul
                if($noteDivision->isDispense()) {
                    continue;
                }

                $resultatDivision = $this->calculateurDivision->calculerDivision($noteDivision);

                if(!$resultatDivision->estComplet) {
                    return new ResultatDto(null, false);
                }

                $somme += $resultatDivision->moyenne;
                $compteur++;

                if(!$resultatDivision->estValide) {
                    $toutesDivisionsValides = false;
                }
            }

            // Toutes les divisions sont dispensées : rien à calculer
            if($compteur === 0){
                return new ResultatDto(null, false);
            }

            $moyenne = $somme / $compteur;
        }

        // Ajout des points du jury et du bonus de l'année
        $moyenne = $this->appliquerPoints($moyenne, $noteAnnee->getPointsJury());
        $moyenne = $this->appliquerPoints($moyenne, $noteAnnee->getBonus());

        // Seuil de validation de l'année (10 par défaut)
        $seuil = $noteAnnee->getAnnee()->getMoyenneValidation() ?? 10.0;

        // Compensable : seule la moyenne compte.
        // Non compensable : il faut aussi que toutes les divisions soient validées.
        if($noteAnnee->getAnnee()->isCompensable()) {
            $estValide = $moyenne >= $seuil;
        } else {
            $estValide = $moyenne >= $seuil && $toutesDivisionsValides;
        }

        return new ResultatDto($moyenne, true, $estValide);
    }

    /**
     * Rajoute des points à la note (points du jury ou bonus)
     */
    private function appliquerPoints(float $note, ?float $pointsJury): float
    {
        return $note + ($pointsJury ?? 0.0);
    }
}