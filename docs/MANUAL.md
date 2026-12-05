# Príručka pre obchodníkov

Ako obchod nastaviť a prevádzkovať. Inštalácia je v [INSTALL.md](INSTALL.md), požiadavky na hosting
v [HOSTING.md](HOSTING.md).

## Prvé kroky po inštalácii

Na **nástenke** je kontrolný zoznam **Spustenie obchodu**. Ukazuje, čo ešte chýba, aby obchod mohol
predávať, a pri každom kroku má tlačidlo, ktoré otvorí správne miesto. Stav sa zisťuje automaticky
z vyplnených údajov, nič sa neodkliká ručne. Keď je všetko hotové, zoznam zmizne. Skryť ho môžete aj
skôr („Skryť zoznam“).

1. **Nastavenia → Obchod:** názov obchodu, kontaktný e-mail a telefón, jazyky a meny.
2. **Nastavenia → Firemné údaje:** obchodné meno, adresa, IČO, DIČ, IČ DPH a bankový účet (zobrazia sa na
   faktúrach, v pätičke a pri platbe prevodom).
3. **Nastavenia → Značka:** logo, ikona a hlavná farba obchodu.
4. **Nastavenia → E-maily:** odosielanie cez SMTP (bez neho e-maily neodchádzajú).
5. **Obsah → Stránky:** doplňte obchodné podmienky, ochranu osobných údajov, dopravu a platbu,
   kontakt a vyhlásenie o prístupnosti. Vzorové texty treba prispôsobiť a dať skontrolovať právnikovi.
6. **Nastavenia → Doprava a Platby:** zapnite spôsoby dopravy (kuriéri, výdajné miesta, osobný odber)
   a platby (prevod s QR kódom, dobierka, karta cez Stripe).
7. **Systém → Stav systému:** skontrolujte, či beží cron a či je všetko zelené.

## Nastavenia

V menu je jediná položka **Nastavenia**. Otvorí prehľad, v ktorom sú všetky nastavenia ako dlaždice
rozdelené do skupín: Obchod, Predaj, Zákazníci a komunikácia, Právne a súkromie, Prepojenia (dopravcovia,
Stripe, strojový preklad) a Pokročilé (SEO, presmerovania, menu administrácie, používatelia).

- Na dlaždici je stav, napríklad *chýba IBAN*, *chýba logo*, *3 aktívne* alebo *neprepojené*. Začnite
  tým, čo je označené oranžovo.
- Vyhľadávanie hore hľadá v názvoch, popisoch aj názvoch polí, napríklad „IBAN“, „logo“ alebo „SMTP“.
- V zoznamoch je tlačidlo **Nastavenia** s ozubeným kolieskom, ktoré otvorí súvisiace nastavenia
  (Objednávky → nezaplatené objednávky, Recenzie, Doklady, Blog, Rezervácie, Produkty a ďalšie).
- Pri spôsobe dopravy cez kuriéra je tlačidlo **Nastavenia dopravcu** (prístupové údaje, štítky).

Staré adresy jednotlivých nastavení (napr. /admin/settings/company) fungujú ďalej.

## Veľkosť obchodu a funkcie

**Nastavenia → Funkcie obchodu** je jediné miesto, kde sa funkcie a moduly zapínajú a vypínajú: podľa
veľkosti obchodu (malý, stredný, veľký) alebo jednotlivo, vrátane modulov (kuriéri, blog, rezervácie,
hodnotenia, účtovné exporty…). Pri zapnutej funkcii je odkaz na jej nastavenia. **Systém → Moduly** je
už iba technický prehľad verzií modulov.

## Trhy (krajiny s vlastným jazykom, menou a cenami)

**Nastavenia → Trhy → Zapnúť trhy** vytvorí hlavný trh (jazyk a mena obchodu, adresy bez predpony). Ďalší trh
pridáte tlačidlom **Vytvoriť**: názov pre zákazníka, predpona adresy (napr. „de“ → /de/…), jazyk, mena (musí mať kurz
v Nastavenia → Meny), krajiny a voliteľne **úprava cien** v percentách. Každý trh je ako samostatný obchod: vlastná
adresa, jazyk, mena, ceny a krajiny doručenia; obsah, sklad a objednávky sú spoločné.

- **Cena na trhu:** bez vlastnej ceny sa použije bežná cena v mene trhu (zadaná alebo prepočítaná kurzom) upravená
  o percentá trhu. Vlastnú cenu pre trh (aj pôvodnú cenu pri zľave) zadáte pri produkte v časti **Ceny na trhoch**,
  pre celý produkt alebo konkrétny variant.
- **Nepredávať na trhoch:** pri produkte vyberte trhy, kde sa produkt nezobrazí a nedá sa kúpiť.
- **Jazyk trhu:** každý trh má jeden jazyk a jednu menu, zákazník prepína iba trh. Na trhu sa celý obchod zobrazí
  v jazyku trhu (slovenčina, čeština, angličtina, nemčina, poľština, maďarčina, ukrajinčina, taliančina, francúzština, španielčina, rumunčina, chorvátčina alebo slovinčina). Texty produktov, kategórií, stránok, dopravy a platby
  preložíte ako doteraz (prepínač jazyka pri produkte, hromadný preklad); kým preklad chýba, zobrazí sa text
  v predvolenom jazyku.
- Vypnutím trhov sa obchod vráti k jazykom a menám z nastavení, trhy a ich ceny ostanú uložené.

## Produkty a sklad

- **Katalóg → Produkty:** názov, popis, fotky, cena (aj v ďalších menách a pre zákaznícke skupiny),
  sklad, varianty (veľkosť, farba), doplnkové voľby, vlastné polia, údaje o výrobcovi (GPSR) a SEO.
  Varianty: v záložke **Možnosti variantov** pridajte možnosť (napr. Farba) s hodnotami – po uložení sa varianty
  vytvoria samé a v záložke **Varianty** im upravíte cenu a sklad.
- **Kategórie** môžu mať obrázok, popis a vlastné bloky. Pri zmene adresy sa stará adresa presmeruje.
  V sekcii **Vzhľad** pri kategórii zvolíte nadpis, banner s nadpisom alebo len obrázok (banner bez nadpisu),
  banner môže byť na celú šírku alebo v šírke stránky so zaoblenými rohmi,
  vypnete odkazy na podkategórie a navigáciu a určíte, či sú bloky kategórie nad produktmi alebo pod nimi.
- **Minimálne množstvo v objednávke:** pri produkte (sekcia Sklad) – zákazník musí objednať aspoň toľko kusov
  tohto produktu, všetky varianty spolu. Pri kategórii – spoločné minimum pre všetky produkty kategórie a jej
  podkategórií, kusy sa sčítajú (napr. minimum 10 vajec: 3 ks jedného druhu + 7 ks iného). Produkty mimo
  kategórie, napr. klietka, sa do minima nerátajú. Kým minimum nie je splnené, košík ukáže, koľko kusov chýba,
  a do pokladne sa nedá pokračovať. Na stránke produktu sa minimum zobrazí ako upozornenie.
- **Typy produktov** určujú, či tovar potrebuje dopravu, či je to jedinečný kus alebo digitálny produkt.
- **Import a export** (Katalóg → Import / Export): CSV a XLSX vrátane variantov a kategórií.
- **Strážny pes:** pri vypredanom tovare sa na stránke produktu zobrazí formulár „Upozorniť ma“. Po naskladnení
  dostane zákazník e-mail automaticky (raz). Zoznam čakajúcich je pri produkte v záložke **Strážny pes**.

## Objednávky

- **Nezaplatené objednávky** (Nastavenia → Nezaplatené objednávky): po koľkých dňoch poslať pripomienku platby
  a po koľkých nezaplatenú objednávku zrušiť (0 = vypnuté). Týka sa nových objednávok s platbou prevodom.
  Funguje cez plánované úlohy – na hostingu nastavte cron (pozri docs/HOSTING.md), inak sa spúšťa pri návštevách.
- **Objednávka na tlač:** upozornenie na novú objednávku má v prílohe PDF na tlač; v detaile objednávky ho
  stiahnete cez **Ďalšie akcie → Tlačiť objednávku**.
- **Doprava podľa krajín** (Nastavenia → Doprava): pri spôsobe dopravy vyberte krajiny, kam doručuje, a v časti
  **Ceny podľa krajiny** pridajte iné ceny pre vybrané krajiny (aj s vlastnou hranicou dopravy zadarmo).
- **Detail objednávky:** tlačidlo „Posunúť“ presunie objednávku na ďalší krok (aj s e-mailom zákazníkovi).
  Pri digitálnych produktoch vytvoríte odkazy na stiahnutie a skopírujete ich, alebo ich pošlete e-mailom.

V **Predaj → Objednávky** meníte stav, vystavujete faktúry a dobropisy, tlačíte štítky zásielok
a posielate zákazníkovi e-maily. Texty e-mailov upravíte v **Obsah → E-mailové šablóny**.
Reklamácie a odstúpenia sú v **Predaj → Reklamácie** (protokol v PDF, dobropis jedným klikom).

## Vzhľad obchodu

**Vzhľad → Šablóny:** výber šablóny s náhľadom (Default, Fresh, Farma, Dielňa, Štúdio, Esencia, Butik, Lupeň, Kapitola, Dvor). **Prispôsobiť** mení farby,
písmo, banery, oznam v hornom pruhu a texty úvodnej stránky so živým náhľadom. Vo viacjazyčnom obchode prepnete
hore **Jazyk textov** a texty šablóny preložíte do každého jazyka (prázdne pole použije text v predvolenom jazyku). Úvodnú stránku,
stránky aj kategórie môžete poskladať z blokov (**Vzhľad → Bloky**), vrátane bloku **Časté otázky**. Ponuky v hlavičke a pätičke
upravíte v **Obsah → Ponuky**. V blogu môžete článok **pripnúť** – zobrazí sa ako veľký banner nad ostatnými článkami.

**Demo:** šablóny s demom (Dielňa, Štúdio, Esencia, Butik, Lupeň, Kapitola, Dvor) majú tlačidlo **Nahrať demo** – nahrá ukážkové produkty, kategórie,
stránky, blog, formuláre, menu a nastavenia vzhľadu s fotkami, aby obchod hneď vyzeral hotový. Režim **Nahradiť**
(iba v obchode bez objednávok) zmaže doterajší obsah, **Pridať** demo doplní. Pred nahratím sa vytvorí záloha,
právne stránky, doprava, platby a nastavenia ostanú. **Exportovať obsah ako demo** stiahne obsah obchodu ako ZIP,
ktorý nahráte v inom obchode cez **Nahrať demo zo súboru**.

## Marketing

Newsletter s dvojitým potvrdením (Mailchimp, Ecomail), pripomienka opusteného košíka, XML feedy
(Heureka, Google, Facebook), meracie kódy (GA4, Google Ads, Meta Pixel – až po súhlase s cookies),
kupóny, darčekové poukážky, hodnotenia produktov a porovnávač.

**Zľava na prvý nákup:** vytvorte kupón (Predaj → Zľavové kódy) so zapnutou voľbou **Iba na prvý nákup** – prijme
ho iba e-mail, ktorý ešte nemá objednávku. V **Nastavenia → Marketing → Uvítacie okno** ho vyberte, nastavte, po
koľkých sekundách sa okno ukáže, a texty pre každý jazyk. Okno uvidí každý návštevník iba raz.

## Zákonné povinnosti

- **Súhlasy a cookies:** lišta cookies s výberom kategórií, záznam súhlasu s obchodnými podmienkami.
- **Ochrana údajov (GDPR):** **Nastavenia → Ochrana údajov** – ako dlho sa uchovávajú logy, IP adresy,
  košíky, objednávky a ďalšie údaje. Zákazník si môže účet zrušiť sám.
- **Zákaznícky účet:** zoznam objednávok s farebným stavom (napr. Pripravená na vyzdvihnutie) a tlačidlom
  **Objednať znova** – položky sa pridajú do košíka v aktuálnych cenách, nedostupné produkty sa preskočia.
- **DPH a OSS:** sadzby podľa krajín, prenesenie daňovej povinnosti s overením IČ DPH (VIES).
- **Omnibus:** najnižšia cena za posledných 30 dní pri zľave.
- **Evidencia obalov (EPR):** **Predaj → Evidencia obalov** – hmotnosť obalov pri produktoch a zásielkach,
  výkaz za štvrťrok alebo rok pre organizáciu zodpovednosti výrobcov.
- **Prístupnosť:** šablóny spĺňajú WCAG 2.1 AA, doplňte vyhlásenie o prístupnosti.

## Prevádzka

- **Zálohy** (Systém → Zálohy): automaticky, s heslom a kópiou na externé úložisko. Po každej zálohe sa
  overí, že sa dá obnoviť.
- **Aktualizácie** (Systém → Aktualizácie): podpísané balíky, záloha pred inštaláciou, vrátenie jedným klikom.
- **Logy** a **Stav systému** ukážu chyby a čo treba opraviť.
- **Používatelia a role:** správcom dajte iba oprávnenia, ktoré potrebujú, a zapnite si dvojfaktorové
  prihlásenie (Profil).
