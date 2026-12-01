<?php

namespace App\Tests\Calcul;

use App\Calcul\CalculateurAnnee;
use App\Calcul\CalculateurDivision;
use App\Calcul\ResultatDto;
use App\Entity\Annee;
use App\Entity\Division;
use App\Entity\Etudiant;
use App\Entity\NoteAnnee;
use App\Entity\NoteDivision;
use App\Repository\NoteDivisionRepository;
use PHPUnit\Framework\TestCase;

class CalculateurAnneeTest extends TestCase 
{
    private Etudiant $etudiant;

    /** @var array<int, NoteDivision> Note de l'étudiant pour chaque division, rangée par division */
    private array $notesParDivision = [];

    /** @var array<int, ResultatDto> résultat du calcul de chaque division, rangé par note de division */
    private array $resultatsDivisions = [];

    protected function setUp(): void
    {
        $this->etudiant = new Etudiant();
    }

    public function testMoyenneSimpleDesDivisions(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 11);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(12 + 11) / 2 = 11.5
        $this->assertSame(11.5, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testNoteSaisiePrimeSurLeCalcul(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 9, valide: false);
        $noteAnnee = $this->creerNoteAnnee($annee)->setNote(15);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //Le calcul donnerait 9, mais la note saisie prime
        $this->assertSame(15.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testDivisionSansNoteRendAnneeIncomplete(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivisionNonSuivie($annee);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //La 2e division n'a pas de note : impossible de calculer la moyenne de l'année
        $this->assertNull($resultat->moyenne);
        $this->assertFalse($resultat->estComplet);
    }

    public function testDivisionIncompleteRendAnneeIncomplete(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: null, complet: false);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //La 2e division a une note mais son calcul est incomplet : impossible de calculer la moyenne de l'année
        $this->assertNull($resultat->moyenne);
        $this->assertFalse($resultat->estComplet);
    }

    public function testDivisionDispenseeExclueDeLaMoyenne(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 11);
        $this->ajouterDivision($annee, moyenne: 2, dispense: true);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //La division dispensée (2) est ignorée : (12 + 11) / 2 = 11.5
        //Sans la dispense, on aurait (12 + 11 + 2) / 3 = 8.33
        $this->assertSame(11.5, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testToutesDivisionsDispenseesRendAnneeIncomplete(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 3, dispense: true);
        $this->ajouterDivision($annee, moyenne: 8, dispense: true);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //Toutes les divisions sont dispensées : aucune note à prendre en compte, pas de moyenne possible
        $this->assertNull($resultat->moyenne);
        $this->assertFalse($resultat->estComplet);
    }

    public function testPointsJuryAjoutes(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 11);
        $noteAnnee = $this->creerNoteAnnee($annee)->setPointsJury(1.5);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //Moyenne des divisions : (12 + 11) / 2 = 11.5, plus 1.5 points de jury = 13
        $this->assertSame(13.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testBonusAjoute(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 11);
        $noteAnnee = $this->creerNoteAnnee($annee)->setBonus(0.5);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //Moyenne des divisions : (12 + 11) / 2 = 11.5, plus 0.5 point de bonus = 12
        $this->assertSame(12.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testPointsJuryEtBonusCumules(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 11);
        $noteAnnee = $this->creerNoteAnnee($annee)->setPointsJury(1.5)->setBonus(0.5);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //Moyenne des divisions : (12 + 11) / 2 = 11.5, plus 1.5 de points de jury = 13, plus 0.5 de point bonus = 13.5
        $this->assertSame(13.5, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testMoyennePileAuSeuilEstValidee(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee();
        $this->ajouterDivision($annee, moyenne: 11);
        $this->ajouterDivision($annee, moyenne: 9, valide: false);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(11 + 9) / 2 = 10 : la moyenne est égale au seuil (10), l'année est validée
        $this->assertSame(10.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testSeuilPersonnalise(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee(seuil: 12);
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 10);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(12 + 10) / 2 = 11 : validée avec le seuil par défaut (10), mais pas avec le seuil de l'année (12)
        $this->assertSame(11.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertFalse($resultat->estValide);
    }

    public function testCompensableValideMalgreUneDivisionRatee(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee(compensable: true);
        $this->ajouterDivision($annee, moyenne: 14);
        $this->ajouterDivision($annee, moyenne: 8, valide: false);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(14 + 8) / 2 = 11 : l'année est compensable, la division ratée (8) est compensée par l'autre (14), l'année est validée
        $this->assertSame(11.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    public function testNonCompensableNonValideeSiUneDivisionRatee(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee(compensable: false);
        $this->ajouterDivision($annee, moyenne: 14);
        $this->ajouterDivision($annee, moyenne: 8, valide: false);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(14 + 8) / 2 = 11 : la moyenne atteint le seuil, mais l'année n'est pas compensable et une division est ratée (8), l'année n'est pas validée
        $this->assertSame(11.0, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertFalse($resultat->estValide);
    }

    public function testNonCompensableValideeSiToutesDivisionsValides(): void
    {
        //ARRANGE
        $annee = $this->creerAnnee(compensable: false);
        $this->ajouterDivision($annee, moyenne: 12);
        $this->ajouterDivision($annee, moyenne: 13);
        $noteAnnee = $this->creerNoteAnnee($annee);

        //ACT
        $resultat = $this->creerCalculateur()->calculerAnnee($noteAnnee);

        //ASSERT
        //(12 + 13) / 2 = 12.5 : l'année n'est pas compensable, mais toutes les divisions sont validées, l'année est validée
        $this->assertSame(12.5, $resultat->moyenne);
        $this->assertTrue($resultat->estComplet);
        $this->assertTrue($resultat->estValide);
    }

    private function creerAnnee(bool $compensable = true, ?float $seuil = null): Annee
    {
        $annee = (new Annee())->setIsCompensable($compensable);

        if($seuil !== null) {
            $annee->setMoyenneValidation($seuil);
        }

        return $annee;
    }

    private function creerNoteAnnee(Annee $annee): NoteAnnee
    {
        $noteAnnee = (new NoteAnnee())
            ->setAnnee($annee)
            ->setEtudiant($this->etudiant)
            ->setNeutraliseNoteMini(false);

        return $noteAnnee;
    }

    private function ajouterDivision(Annee $annee, ?float $moyenne, bool $complet = true, bool $valide = true, bool $dispense = false): void
    {
        $division = (new Division())->setNom('S1');
        $annee->addDivision($division);

        $noteDivision = (new NoteDivision())
            ->setDivision($division)
            ->setEtudiant($this->etudiant)
            ->setNeutraliseNoteMini(false)
            ->setIsDispense($dispense);
        
        $this->notesParDivision[spl_object_id($division)] = $noteDivision;

        $this->resultatsDivisions[spl_object_id($noteDivision)] = new ResultatDto($moyenne, $complet, $valide);
    }


    private function ajouterDivisionNonSuivie(Annee $annee): void
    {
        $division = (new Division())->setNom('S1');
        $annee->addDivision($division);
    }

    private function creerCalculateur(): CalculateurAnnee
    {
        $calculateurDivision = $this->createMock(CalculateurDivision::class);
        $calculateurDivision->method('calculerDivision')->willReturnCallback(
            fn (NoteDivision $noteDivision) => $this->resultatsDivisions[spl_object_id($noteDivision)]
        );

        $noteDivisionRepository = $this->createMock(NoteDivisionRepository::class);
        $noteDivisionRepository->method('findOneBy')->willReturnCallback(
            fn (array $criteres) => $this->notesParDivision[spl_object_id($criteres['division'])] ?? null
        );

        return new CalculateurAnnee($calculateurDivision, $noteDivisionRepository);
    }
}