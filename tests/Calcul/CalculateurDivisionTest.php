<?php

namespace App\Tests\Calcul;

use App\Calcul\CalculateurDivision;
use App\Calcul\CalculateurGroupe;
use App\Calcul\ResultatDto;
use App\Entity\Division;
use App\Entity\Etudiant;
use App\Entity\Groupe;
use App\Entity\NoteDivision;
use App\Entity\NoteGroupe;
use App\Repository\NoteGroupeRepository;
use PHPUnit\Framework\TestCase;

class CalculateurDivisionTest extends TestCase
{
    private Etudiant $etudiant;
    private ?NoteGroupe $noteGroupe = null;
    private ResultatDto $resultatGroupe;

    protected function setUp(): void
    {
        $this->etudiant = new Etudiant();
        $this->resultatGroupe = new ResultatDto(null, false);
    }

    public function testMoyenneEgaleAuGroupeRacine(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(12);
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        $this->assertSame(12.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testPointsJuryAjoutes(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(12);
        $noteDivision = $this->creerNoteDivision($division)->setPointsJury(1.5);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        // 12 + 1.5 points jury = 13.5
        $this->assertSame(13.5, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testNoteSaisiePrimeSurLeCalcul(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(12);
        $noteDivision = $this->creerNoteDivision($division)->setNote(15);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        //Le calcul donnerait 12, mais la note saisie à la main prime
        $this->assertSame(15.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    } 
    
    public function testGroupeIncompletRendDivisionIncomplete(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(null, false);
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        $this->assertNull($resultat->moyenne);
        $this->assertFalse($resultat->estComplet);
    }

    public function testSansNoteGroupeDivisionIncomplete(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        // On simule une inscription pédagogique incomplète :
        // aucune NoteGroupe n'existe pour le groupe racine de cette division
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        $this->assertNull($resultat->moyenne);
        $this->assertFalse($resultat->estComplet);
    }

    public function testMoyenneEgaleAuSeuilEstValide(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(10);
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        // 10 >= 10 (seuil par défaut) → validée
        $this->assertTrue($resultat->estValide);
        $this->assertSame(10.0, $resultat->moyenne);
    }

    public function testMoyenneSousLeSeuilNonValide(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(9.80);
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        // 9.80 < 10 (seuil par défaut) → non validée
        $this->assertFalse($resultat->estValide);
        $this->assertSame(9.80, $resultat->moyenne);
    }

    public function testSeuilPersonnalise(): void
    {
        //ARRANGE
        $division = $this->creerDivision(12);
        $this->groupeRacineVaut(11);
        $noteDivision = $this->creerNoteDivision($division);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        // La moyenne 11 ici n'est pas valide car le seuil est à 12
        $this->assertFalse($resultat->estValide);
    }

    public function testPointsJuryFontPasserLeSeuil(): void
    {
        //ARRANGE
        $division = $this->creerDivision();
        $this->groupeRacineVaut(9.5);
        $noteDivision = $this->creerNoteDivision($division)->setPointsJury(1.5);

        //ACT
        $resultat = $this->creerCalculateur()->calculerDivision($noteDivision);

        //ASSERT
        //9.5 < 10 -> le groupe seul ne valide pas la division
        //mais 9.5 + 1.5 points jury = 11 >= 10 (seuil par défaut) -> validée
        $this->assertTrue($resultat->estValide);
        $this->assertTrue($resultat->estComplet);
        $this->assertSame(11.0, $resultat->moyenne);
    }

    private function creerDivision(?float $seuil = null): Division
    {
        $groupe = (new Groupe())->setNom("S1");

        $division = (new Division())->setGroupe($groupe);

        if($seuil !== null) {
            $division->setMoyenneValidation($seuil);
        }

        return $division;
    }

    private function creerNoteDivision(Division $division): NoteDivision
    {
        $noteDivision = (new NoteDivision())
            ->setDivision($division)
            ->setEtudiant($this->etudiant)
            ->setIsDispense(false)
            ->setNeutraliseNoteMini(false);

        return $noteDivision;
    }

    private function groupeRacineVaut(?float $moyenne, bool $complet = true): void
    {
        $this->noteGroupe = (new NoteGroupe())->setEtudiant($this->etudiant);
        $this->resultatGroupe = new ResultatDto($moyenne, $complet);
    }

    private function creerCalculateur(): CalculateurDivision
    {
        $calculateurGroupe = $this->createMock(CalculateurGroupe::class);
        $calculateurGroupe->method('calculerGroupe')->willReturn($this->resultatGroupe);

        $noteGroupeRepository = $this->createMock(NoteGroupeRepository::class);
        $noteGroupeRepository->method('findOneBy')->willReturn($this->noteGroupe);


        return new CalculateurDivision($calculateurGroupe, $noteGroupeRepository);
    }

}