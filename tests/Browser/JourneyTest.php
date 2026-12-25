<?php

namespace App\Tests\Browser;

use App\Tests\Support\Images;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Panther\Client;

final class JourneyTest extends BrowserTestCase
{
    /** Un vrai clic : échoue si un autre élément recouvre le bouton. */
    private function click(Client $client, string $xpath): void
    {
        $element = $client->findElement(WebDriverBy::xpath($xpath));
        $client->executeScript('arguments[0].scrollIntoView({block: "center", behavior: "instant"})', [$element]);
        $element->click();
    }

    #[TestWith([375])]
    #[TestWith([1360])]
    public function testVisitorGoesFromHouseToQuote(int $width): void
    {
        $client = self::browser($width);
        $client->request('GET', '/');
        $client->waitFor('[data-picker] button');
        $this->click($client, '//*[contains(@class, "room") and @data-trade="chauffe-eau"]');
        self::assertSelectorTextContains('[data-picker] [aria-pressed=true]', 'Chauffe-eau');
        $this->click($client, '//button[@class="opt" and .="Remplacer un chauffe-eau"]');
        self::assertSelectorTextContains('.result', '700');
        $this->click($client, '//*[@class="result"]//a');
        self::assertNotSame('', $client->executeScript('return document.querySelector("#devis_intervention").value'));

        usleep(3_000_000); // Un envoi immédiat serait pris pour celui d'un robot
        $client->executeScript('document.querySelector("#devis_phone").value = "123"');
        $client->findElement(WebDriverBy::cssSelector('#devis_name'))->sendKeys("Essai $width");
        $client->findElement(WebDriverBy::cssSelector('#devis_town'))->sendKeys('Riom');
        $client->findElement(WebDriverBy::cssSelector('#devis_message'))->sendKeys('Le ballon fuit.');
        $client->findElement(WebDriverBy::cssSelector('#devis_photos'))->sendKeys(Images::jpeg(1200, 800));
        $this->click($client, '//form[@data-quote-form]//button[contains(@class, "btn")]');
        $client->waitForVisibility('[data-field=phone] .field-error');
        self::assertSame("Essai $width", $client->executeScript('return document.querySelector("#devis_name").value'), 'La saisie reste après une erreur.');

        $client->executeScript('document.querySelector("#devis_phone").value = ""');
        $client->findElement(WebDriverBy::cssSelector('#devis_phone'))->sendKeys('06 39 98 00 33');
        $this->click($client, '//form[@data-quote-form]//button[contains(@class, "btn")]');
        $client->waitFor('.form-status.ok');
        self::assertSelectorTextContains('.form-status.ok', 'bien envoyée');
        self::assertStringContainsString("Essai $width", self::console('dbal:run-sql', 'SELECT name FROM quote_request'));
    }

    public function testArtisanPublishesProjectFromPhone(): void
    {
        $client = self::browser(375);
        preg_match_all('/: (\S+)\s*$/m', self::console('app:utilisateur:creer', 'essai@thp.test', '--role=artisan', '--generer'), $password);
        $client->request('GET', '/gestion/connexion');
        $client->findElement(WebDriverBy::cssSelector('input[type=email]'))->sendKeys('essai@thp.test');
        $client->findElement(WebDriverBy::cssSelector('input[type=password]'))->sendKeys(end($password[1]) ?: '');
        $this->click($client, '//button[contains(., "Me connecter")]');
        $client->waitFor('input[autocomplete=one-time-code]');
        preg_match('/\b\d{6}\b/', self::console('dbal:run-sql', "SELECT email_auth_code FROM user WHERE email = 'essai@thp.test'"), $code);
        $client->findElement(WebDriverBy::cssSelector('input[autocomplete=one-time-code]'))->sendKeys($code[0] ?? '');
        $this->click($client, '//button[contains(., "Continuer")]');
        $client->waitFor('.big-actions');
        $this->click($client, '//a[contains(., "Ajouter un chantier")]');

        $client->waitFor('.field-collection-add-button');
        sleep(1); // Le script d'EasyAdmin s'attache après le chargement
        $this->click($client, '//button[contains(@class, "field-collection-add-button")]');
        $client->waitFor('.media-picker button');
        $this->click($client, '//*[contains(@class, "media-picker")]//button[contains(., "Choisir")]');
        $client->waitForVisibility('.media-dialog input[type=file]');
        $client->findElement(WebDriverBy::cssSelector('.media-dialog input[type=file]'))->sendKeys(Images::jpeg(2400, 1600));
        $client->findElement(WebDriverBy::cssSelector('.media-upload input[type=text]'))->sendKeys('Douche terminée');
        $this->click($client, '//button[contains(., "Ajouter cette image")]');
        $client->waitForInvisibility('.media-dialog');
        self::assertNotSame('', $client->executeScript('return document.querySelector(".media-picker input").value'));
        $client->findElement(WebDriverBy::cssSelector('#Project_town'))->sendKeys('Volvic');
        $client->executeScript('document.querySelector("#Project_published").checked = true');
        $this->click($client, '//button[contains(., "Enregistrer")]');
        $client->waitFor('.content-header-title');

        $client->request('GET', '/realisations');
        self::assertSelectorTextContains('.cards', 'Volvic');
        self::assertGreaterThan(0, $client->executeScript('return document.querySelector(".card img").naturalWidth'));
    }
}
